<?php
// Admin Board Update API (generic UPDATE)
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json; charset=utf-8');

try { $db = Database::getInstance(); $pdo = $db->getConnection(); } catch (Exception $e) { echo json_encode(['error'=>'DB connection failed']); exit; }

$table = $_POST['table'] ?? '';
$pk = $_POST['pk'] ?? 'wr_id';
$id = $_POST['id'] ?? null;

if ($table === '' || $id === null) { echo json_encode(['error'=>'table and id required']); exit; }

// Read input data (JSON or form fields)
$payload = [];
if (!empty($_POST['data'])) {
    $json = $_POST['data'];
    $payload = json_decode($json, true);
    if (!is_array($payload)) $payload = [];
} else {
    $payload = $_POST;
    unset($payload['table'], $payload['pk'], $payload['id']);
}

try {
    // columns from table
    $columns = method_exists($db, 'getColumns') ? $db->getColumns($table) : [];
    if (!$columns) {
        $desc = $pdo->query('DESCRIBE `'.str_replace(['`','"'],'',$table).'`');
        $columns = array_map(function($r){ return is_array($r)?$r['Field']:($r->Field??null); }, $desc->fetchAll(PDO::FETCH_ASSOC));
    }
    if (!$columns) { echo json_encode(['error'=>'failed to read table columns']); exit; }

    // Filter payload to only known columns; do not update primary key
    unset($payload[$pk]);
    $data = [];
    foreach ($payload as $k=>$v) {
        if (in_array($k, $columns, true)) { $data[$k] = $v; }
    }
    if (!$data) { echo json_encode(['error'=>'no valid fields to update']); exit; }

    $set = [];
    $vals = [];
    foreach ($data as $k=>$v) { $set[] = '`'.$k.'` = ?'; $vals[] = $v; }
    $vals[] = $id;
    $sql = 'UPDATE `'.str_replace(['`','"'],'',$table).'` SET '.implode(', ', $set).' WHERE `'.str_replace(['`','"'],'',$pk).'` = ?';
    $stmt = $pdo->prepare($sql);
    $ok = $stmt->execute($vals);

    echo json_encode(['success'=>(bool)$ok, 'affected'=>$stmt->rowCount()]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
