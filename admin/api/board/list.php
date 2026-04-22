<?php
// Admin Board List API
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
} catch (Exception $e) {
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

$bo_table = isset($_GET['bo_table']) ? trim($_GET['bo_table']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_type = isset($_GET['search_type']) ? trim($_GET['search_type']) : 'subject';
$per_page = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 20;

if ($bo_table === '') {
    echo json_encode(['error' => '게시판 테이블명이 필요합니다.']);
    exit;
}

// NOTE: Do not auto-prefix. Use provided table name as-is.

// Safety: verify table exists
try {
    $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $check->execute([$bo_table]);
    if ((int)$check->fetchColumn() === 0) {
        echo json_encode(['error' => '존재하지 않는 게시판 테이블입니다: ' . $bo_table]);
        exit;
    }
} catch (Exception $e) {
    try {
        $test = $pdo->prepare("SELECT 1 FROM {$bo_table} LIMIT 1");
        $test->execute();
    } catch (Exception $e2) {
        echo json_encode(['error' => '존재하지 않는 게시판 테이블입니다: ' . $bo_table]);
        exit;
    }
}

$where = [];
$params = [];
if ($search !== '') {
    switch ($search_type) {
        case 'subject': $where[] = "wr_subject LIKE ?"; $params[] = "%{$search}%"; break;
        case 'content': $where[] = "wr_content LIKE ?"; $params[] = "%{$search}%"; break;
        case 'name':    $where[] = "wr_name LIKE ?";    $params[] = "%{$search}%"; break;
        case 'all':     $where[] = "(wr_subject LIKE ? OR wr_content LIKE ? OR wr_name LIKE ?)"; $params[] = "%{$search}%"; $params[] = "%{$search}%"; $params[] = "%{$search}%"; break;
    }
}
$where_sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$count_sql = "SELECT COUNT(*) FROM {$bo_table} {$where_sql}";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$total_pages = (int)ceil($total / $per_page);
$offset = ($page - 1) * $per_page;

$list_sql = "SELECT wr_id, wr_num, wr_reply, wr_comment, wr_subject, wr_name, wr_datetime, wr_hit, wr_good, wr_nogood, wr_is_comment, wr_option, wr_seo_title, wr_1, wr_2, wr_3, wr_4, wr_5, wr_6, wr_7, wr_8, wr_9, wr_10 FROM {$bo_table} {$where_sql} ORDER BY wr_num ASC, wr_reply ASC LIMIT {$per_page} OFFSET {$offset}";
$ls = $pdo->prepare($list_sql);
$ls->execute($params);
$posts = $ls->fetchAll(PDO::FETCH_ASSOC);

// attachment count (if table exists)
try {
    $file_stmt = $pdo->prepare("SELECT COUNT(*) FROM g5_board_file WHERE bo_table = ? AND wr_id = ?");
    foreach ($posts as &$p) {
        $file_stmt->execute([$bo_table, $p['wr_id']]);
        $p['file_count'] = (int)$file_stmt->fetchColumn();
        $p['wr_datetime_formatted'] = date('Y-m-d H:i', strtotime($p['wr_datetime']));
        $p['wr_subject_short'] = (mb_strlen($p['wr_subject'], 'UTF-8') > 50) ? (mb_substr($p['wr_subject'], 0, 50, 'UTF-8') . '...') : $p['wr_subject'];
    }
} catch (Exception $e) {
    foreach ($posts as &$p) { $p['file_count'] = 0; $p['wr_datetime_formatted'] = date('Y-m-d H:i', strtotime($p['wr_datetime'])); $p['wr_subject_short'] = $p['wr_subject']; }
}

echo json_encode([
    'success' => true,
    'data' => [
        'posts' => $posts,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $per_page,
            'total_count' => $total,
            'total_pages' => $total_pages
        ],
        'search' => [ 'keyword' => $search, 'type' => $search_type ]
    ]
], JSON_UNESCAPED_UNICODE);
