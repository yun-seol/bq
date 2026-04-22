<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

$data = $_POST;
if (empty($data) && (($_SERVER['CONTENT_TYPE'] ?? '') === 'application/json')) {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true) ?: [];
}

$program_id = (int)($data['program_id'] ?? 0);
$round_id = isset($data['round_id']) ? (int)$data['round_id'] : 0;
$name = trim((string)($data['name'] ?? ''));
$phone = trim((string)($data['phone'] ?? ''));
$people_count = (int)($data['people_count'] ?? 1);
$apply_date = isset($data['apply_date']) ? (string)$data['apply_date'] : null;
$round_no = isset($data['round_no']) ? (int)$data['round_no'] : null;

if ($program_id<=0 || $name==='' || $phone==='') { echo json_encode(['success'=>false,'error'=>'program_id, name, phone required']); exit; }
if ($round_id<=0) { echo json_encode(['success'=>false,'error'=>'round_id required']); exit; }

try {
  // Validate round belongs to program and is open
  $chk = $pdo->prepare('SELECT program_id, status FROM `edu_program_rounds` WHERE id = ?');
  $chk->execute([$round_id]);
  $round = $chk->fetch(PDO::FETCH_ASSOC);
  if (!$round) { echo json_encode(['success'=>false,'error'=>'invalid round_id']); exit; }
  if ((int)$round['program_id'] !== $program_id) { echo json_encode(['success'=>false,'error'=>'round does not belong to program']); exit; }
  if (isset($round['status']) && $round['status'] !== 'open') { echo json_encode(['success'=>false,'error'=>'round not open']); exit; }

  // Determine round_no as the 1-based order by start time within the program
  $ord = $pdo->prepare('SELECT id FROM `edu_program_rounds` WHERE program_id = ? ORDER BY round_start ASC, id ASC');
  $ord->execute([$program_id]);
  $ids = $ord->fetchAll(PDO::FETCH_COLUMN) ?: [];
  $round_no_val = null;
  foreach ($ids as $idx => $rid) { if ((int)$rid === (int)$round_id) { $round_no_val = $idx + 1; break; } }

  // Insert application (apply_date defaults to today if not provided)
  $stmt = $pdo->prepare('INSERT INTO `edu_applications` (program_id, round_id, apply_date, round_no, name, phone, people_count) VALUES (?,?,?,?,?,?,?)');
  $ok = $stmt->execute([$program_id, $round_id, $apply_date ?? date('Y-m-d'), $round_no_val, $name, $phone, $people_count]);
  echo json_encode(['success'=>(bool)$ok,'id'=>$pdo->lastInsertId()]);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
