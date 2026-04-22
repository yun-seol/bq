<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB 연결 실패'], JSON_UNESCAPED_UNICODE); exit; }

$raw = file_get_contents('php://input');
$data = [];
if ($raw) { $data = json_decode($raw, true) ?: []; }
if (empty($data) && !empty($_POST)) { $data = $_POST; }

$id          = isset($data['id']) ? (int)$data['id'] : 0;
$program_id  = isset($data['program_id']) ? (int)$data['program_id'] : 0;
$round_date  = isset($data['round_date']) && $data['round_date'] !== '' ? (string)$data['round_date'] : null;
$round_start = isset($data['round_start']) && $data['round_start'] !== '' ? (string)$data['round_start'] : null;
$round_end   = isset($data['round_end']) && $data['round_end'] !== '' ? (string)$data['round_end'] : null;
$capacity    = (isset($data['capacity']) && $data['capacity'] !== '') ? (int)$data['capacity'] : null;
$price       = (isset($data['price']) && $data['price'] !== '') ? (int)$data['price'] : null;
$status      = isset($data['status']) && $data['status'] !== '' ? (string)$data['status'] : 'open';
$notes       = isset($data['notes']) && $data['notes'] !== '' ? (string)$data['notes'] : null;

if ($program_id <= 0) { echo json_encode(['success'=>false,'error'=>'program_id required'], JSON_UNESCAPED_UNICODE); exit; }
if ($status && !in_array($status, ['open','closed','cancelled'], true)) { echo json_encode(['success'=>false,'error'=>'invalid status'], JSON_UNESCAPED_UNICODE); exit; }

// Normalize and validate time fields to HH:MM:00 and whole hour (minutes must be 00)
$normalizeTime = function($t) {
  if ($t === null || $t === '') return null;
  // accept HH:MM or HH:MM:SS
  if (!preg_match('/^\d{2}:\d{2}(?::\d{2})?$/', $t)) return false;
  $parts = explode(':', $t);
  $h = (int)$parts[0]; $m = (int)$parts[1];
  if ($m !== 0) return false;
  if ($h < 0 || $h > 23 || $m < 0 || $m > 59) return false;
  return sprintf('%02d:%02d:00', $h, $m);
};

$round_start = $normalizeTime($round_start);
if ($round_start === false) { echo json_encode(['success'=>false,'error'=>'시작 시간은 HH:MM 형식이며 분은 00이어야 합니다.'], JSON_UNESCAPED_UNICODE); exit; }
$round_end = $normalizeTime($round_end);
if ($round_end === false) { echo json_encode(['success'=>false,'error'=>'종료 시간은 HH:MM 형식이며 분은 00이어야 합니다.'], JSON_UNESCAPED_UNICODE); exit; }

if ($round_start !== null && $round_end !== null) {
  if (strtotime($round_start) >= strtotime($round_end)) {
    echo json_encode(['success'=>false,'error'=>'종료 시간은 시작 시간보다 늦어야 합니다.'], JSON_UNESCAPED_UNICODE); exit;
  }
}

try {
  if ($id > 0) {
    // update
    $sql = "UPDATE `edu_program_rounds` SET program_id=?, round_date=?, round_start=?, round_end=?, capacity=?, price=?, status=?, notes=?, updated_at=NOW() WHERE id=?";
    $ok = $pdo->prepare($sql)->execute([$program_id,$round_date,$round_start,$round_end,$capacity,$price,$status,$notes,$id]);
  } else {
    // insert
    $sql = "INSERT INTO `edu_program_rounds` (program_id, round_date, round_start, round_end, capacity, price, status, notes) VALUES (?,?,?,?,?,?,?,?)";
    $ok = $pdo->prepare($sql)->execute([$program_id,$round_date,$round_start,$round_end,$capacity,$price,$status,$notes]);
    $id = (int)$pdo->lastInsertId();
  }
  echo json_encode(['success'=>(bool)$ok,'id'=>$id], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
