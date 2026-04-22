<?php
require_once __DIR__ . '/../../admin/config/Database.php';
require_once __DIR__ . '/../../admin/config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$page = max(1, (int)($_GET['page'] ?? 1));
$size = min(100, max(1, (int)($_GET['size'] ?? 20)));
$offset = ($page - 1) * $size;
$q = trim((string)($_GET['q'] ?? ''));
$tag = trim((string)($_GET['tag'] ?? ''));
$initial = trim((string)($_GET['initial'] ?? ''));

// 한글 초성 범위 매핑
$initialRanges = [
  'ㄱ' => ['가','깋'],
  'ㄲ' => ['까','낗'], // 사용하지 않음, ㄱ에 포함하지 않음
  'ㄴ' => ['나','닣'],
  'ㄷ' => ['다','딯'],
  'ㄸ' => ['따','띻'],
  'ㄹ' => ['라','맇'],
  'ㅁ' => ['마','밓'],
  'ㅂ' => ['바','빟'],
  'ㅃ' => ['빠','삫'],
  'ㅅ' => ['사','싷'],
  'ㅆ' => ['싸','앃'],
  'ㅇ' => ['아','잏'],
  'ㅈ' => ['자','짛'],
  'ㅉ' => ['짜','찧'],
  'ㅊ' => ['차','칳'],
  'ㅋ' => ['카','킿'],
  'ㅌ' => ['타','팋'],
  'ㅍ' => ['파','핗'],
  'ㅎ' => ['하','힣'],
];

$where = '1=1'; $params=[];
if ($q !== '') {
  $where .= ' AND (p.korean_name LIKE ? OR p.english_name LIKE ? OR p.scientific_name LIKE ?)';
  array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
}
if ($initial !== '' && isset($initialRanges[$initial])) {
  [$s,$e] = $initialRanges[$initial];
  $where .= ' AND (p.korean_name >= ? AND p.korean_name <= ?)';
  array_push($params, $s, $e);
}
if ($tag !== '') {
  $where .= ' AND EXISTS (SELECT 1 FROM plant_tags t WHERE t.plant_id = p.id AND t.tag LIKE ?)';
  $params[] = '%'.$tag.'%';
}

try {
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM plants p WHERE $where");
  $stmt->execute($params);
  $total = (int)$stmt->fetchColumn();

  $sql = "SELECT p.*, (
    SELECT GROUP_CONCAT(t.tag ORDER BY t.tag SEPARATOR ',') FROM plant_tags t WHERE t.plant_id = p.id
  ) AS tags FROM plants p WHERE $where ORDER BY p.id DESC LIMIT $size OFFSET $offset";
  $st = $pdo->prepare($sql);
  $st->execute($params);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC);
  echo json_encode(['success'=>true,'items'=>$rows,'page'=>$page,'size'=>$size,'total'=>$total], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
