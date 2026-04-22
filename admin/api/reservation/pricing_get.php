<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

try {
  $row = $pdo->query("SELECT price_child, price_teen, price_adult FROM group_reservation_pricing WHERE id=1")->fetch(PDO::FETCH_ASSOC);
  if (!$row) { $row = ['price_child'=>1000,'price_teen'=>1500,'price_adult'=>2000]; }
  echo json_encode(['success'=>true,'pricing'=>$row], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
