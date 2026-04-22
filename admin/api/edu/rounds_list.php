<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB 연결 실패'], JSON_UNESCAPED_UNICODE); exit; }

$program_id = (int)($_GET['program_id'] ?? 0);
if ($program_id <= 0) { echo json_encode(['success'=>false,'error'=>'program_id required'], JSON_UNESCAPED_UNICODE); exit; }

try {
  $sql = "SELECT id, program_id, round_start, round_end, capacity, price, status, notes, created_at, updated_at
          FROM `edu_program_rounds` WHERE `program_id` = ?
          ORDER BY round_start ASC";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([$program_id]);
  $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  echo json_encode(['success'=>true,'items'=>$items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
