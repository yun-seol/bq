<?php
require_once __DIR__ . '/../../admin/config/Database.php';
require_once __DIR__ . '/../../admin/config/config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();

    $size = isset($_GET['size']) ? (int)$_GET['size'] : 10;
    if ($size < 1) $size = 10;
    if ($size > 50) $size = 50;

    // 식물 목록 조회 (최신순)
    $sql = "SELECT 
                p.id, 
                p.korean_name, 
                p.scientific_name, 
                p.thumb_url AS t_url,
                (SELECT pp.file_url 
                 FROM plant_photos pp 
                 WHERE pp.plant_id = p.id 
                 ORDER BY pp.sort_order ASC, pp.id ASC 
                 LIMIT 1) as first_photo
            FROM plants p
            ORDER BY p.id DESC
            LIMIT :limit";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $size, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // [디버깅] 쿼리 결과 덤프
    echo "<pre style='background:#fff;color:#000;padding:20px;z-index:9999;position:relative;'>";
    echo "<h1>Debug: DB Rows</h1>";
    print_r($rows);
    echo "</pre>";
    exit;

    $items = [];
    foreach ($rows as $row) {
        // 별칭으로 접근
        $tVal = isset($row['t_url']) ? trim((string)$row['t_url']) : '';
        $pVal = isset($row['first_photo']) ? trim((string)$row['first_photo']) : '';

        $img = null;
        if ($tVal !== '') {
            $img = $tVal;
        } elseif ($pVal !== '') {
            $img = $pVal;
        }

        // 경로 보정
        if ($img && !preg_match('~^(http|/|data:)~i', $img)) {
            $img = '/' . $img;
        }

        $items[] = [
            'id' => $row['id'],
            'title' => $row['korean_name'] ?? '',
            'subtitle' => $row['scientific_name'] ?? '',
            'image_url' => $img,
            'url' => '/plants/introduction/view.php?id=' . ($row['id'] ?? 0),
            'raw_thumb' => $tVal // 디버그 확인용
        ];
    }

    echo json_encode(['success' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
