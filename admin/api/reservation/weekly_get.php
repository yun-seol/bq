<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

try {
  $rows = $pdo->query('SELECT weekday, is_closed FROM group_reservation_weekly_closed ORDER BY weekday')->fetchAll(PDO::FETCH_ASSOC) ?: [];
  $map = [];
  foreach ($rows as $r) { $map[(int)$r['weekday']] = (int)$r['is_closed']; }
  $out = [];
  for ($i=0;$i<=6;$i++) { $out[] = ['weekday'=>$i,'is_closed'=> (int)($map[$i] ?? 0) ]; }
  echo json_encode(['success'=>true,'items'=>$out], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
