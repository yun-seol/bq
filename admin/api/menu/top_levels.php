<?php
require_once __DIR__ . '/../../config/cms_config.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = getCMSConnection();
if (!$pdo) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$site_id = (int)($_GET['site_id'] ?? 0);
try {
  // 최상위 메뉴: 코드 길이 3, 노출가능(visible=1)
  // 사이트가 지정되면 해당 사이트만, 아니면 모든 사이트에서 노출되는 것 우선
  if ($site_id > 0) {
    $sql = "SELECT mn_id, mn_code, mn_name, mn_site FROM ".CMS_TABLE_MENUS." WHERE mn_site = ? AND (mn_parent='' OR mn_parent IS NULL) AND LENGTH(mn_code)=3 AND mn_visible=1 ORDER BY mn_rank ASC";
    $st = $pdo->prepare($sql); $st->execute([$site_id]);
  } else {
    $sql = "SELECT mn_id, mn_code, mn_name, mn_site FROM ".CMS_TABLE_MENUS." WHERE (mn_parent='' OR mn_parent IS NULL) AND LENGTH(mn_code)=3 AND mn_visible=1 ORDER BY mn_site, mn_rank ASC";
    $st = $pdo->query($sql);
  }
  $items = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
  echo json_encode(['success'=>true,'items'=>$items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
