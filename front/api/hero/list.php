<?php
require_once __DIR__ . '/../../admin/config/Database.php';
require_once __DIR__ . '/../../admin/config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$table = DB_PREFIX . 'main_images';
$sub_code = isset($_GET['sub_code']) ? (int)$_GET['sub_code'] : 0;
$active_only = isset($_GET['active_only']) ? (int)$_GET['active_only'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10; if ($limit <= 0 || $limit > 100) $limit = 10;

$where = '1=1'; $params = [];
if ($active_only) { $where .= ' AND is_active = 1'; }
// 기간 조건: 현재 시점이 시작 ~ 종료 범위 내(널 허용)
$where .= ' AND (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW())';
// 노출 위치: sub_code가 있으면 해당 sub_code 또는 공통(main) 포함, 없으면 main만
if ($sub_code > 0) {
  $where .= " AND ((position = 'sub' AND sub_code = ?) OR position = 'main')";
  $params[] = $sub_code;
} else {
  $where .= " AND position = 'main'";
}

try {
  $sql = "SELECT id, title, media_type, image_url, video_url, link_url, target, position, sub_code, start_date, end_date, is_active, sort_order
          FROM `{$table}` WHERE {$where} ORDER BY sort_order ASC, id DESC LIMIT {$limit}";
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
  echo json_encode(['success'=>true,'items'=>$items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
