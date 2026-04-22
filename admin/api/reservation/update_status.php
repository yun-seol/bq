<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$input = $_POST;
if (empty($input) && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $input = json_decode($raw, true) ?: [];
}

$id = isset($input['id']) ? (int)$input['id'] : 0;
$status = isset($input['status']) ? (string)$input['status'] : '';
if ($id <= 0 || !in_array($status, ['pending','confirmed','cancelled'])) { echo json_encode(['success'=>false,'message'=>'잘못된 요청']); exit; }

try {
  $pdo->beginTransaction();

  $st = $pdo->prepare('SELECT id, reserved_date, slot_code, people_count, status FROM group_reservations WHERE id = ? FOR UPDATE');
  $st->execute([$id]);
  $row = $st->fetch(PDO::FETCH_ASSOC);
  if (!$row) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>'예약 정보를 찾을 수 없습니다.']);
    exit;
  }

  $prevStatus = (string)($row['status'] ?? '');
  $date = (string)($row['reserved_date'] ?? '');
  $slot = (string)($row['slot_code'] ?? '');
  $people = (int)($row['people_count'] ?? 0);
  if ($people < 0) { $people = 0; }

  $isAdminCancelTransition = ($prevStatus !== 'cancelled' && $status === 'cancelled');

  if ($prevStatus !== $status && $people > 0) {
    if ($prevStatus !== 'cancelled' && $status === 'cancelled') {
      $upTs = $pdo->prepare('UPDATE group_reservation_timeslots SET reserved_count = GREATEST(0, reserved_count - ?) WHERE reserved_date = ? AND slot_code = ?');
      $upTs->execute([$people, $date, $slot]);
      if ($upTs->rowCount() === 0) {
        $pdo->rollBack();
        echo json_encode(['success'=>false,'message'=>'회차 정보를 찾을 수 없습니다.']);
        exit;
      }
    } else if ($prevStatus === 'cancelled' && $status !== 'cancelled') {
      $upTs = $pdo->prepare('UPDATE group_reservation_timeslots SET reserved_count = reserved_count + ? WHERE reserved_date = ? AND slot_code = ? AND (capacity - reserved_count) >= ?');
      $upTs->execute([$people, $date, $slot, $people]);
      if ($upTs->rowCount() === 0) {
        $pdo->rollBack();
        echo json_encode(['success'=>false,'message'=>'정원 초과로 상태를 변경할 수 없습니다.']);
        exit;
      }
    }
  }

  if ($isAdminCancelTransition) {
    $memoLine = '관리자 취소: ' . date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("UPDATE group_reservations SET status = ?, updated_at = NOW(), memo = TRIM(CONCAT(COALESCE(memo,''), CASE WHEN memo IS NULL OR memo='' THEN '' ELSE CHAR(10) END, ?)) WHERE id = ?");
    $stmt->execute([$status, $memoLine, $id]);
  } else {
    $stmt = $pdo->prepare('UPDATE group_reservations SET status = ?, updated_at = NOW() WHERE id = ?');
    $stmt->execute([$status, $id]);
  }
  $affected = $stmt->rowCount();

  $pdo->commit();

  try {
    $actorAdminId = (isset($_SESSION) && isset($_SESSION['admin_id'])) ? (int)$_SESSION['admin_id'] : null;
    $log = $pdo->prepare('INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)');
    $log->execute([
      'reservation_status_update','reservation',(string)$id,
      json_encode(['prev_status'=>$prevStatus,'next_status'=>$status,'reserved_date'=>$date,'slot_code'=>$slot,'people_count'=>$people,'actor_admin_id'=>$actorAdminId], JSON_UNESCAPED_UNICODE),
      $_SERVER['REMOTE_ADDR'] ?? null
    ]);
  } catch (Throwable $e) { }

  echo json_encode(['success'=>true,'affected'=>$affected]);
} catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
