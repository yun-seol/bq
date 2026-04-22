<?php
// Admin Board Create API (generic INSERT)
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json; charset=utf-8');

try { $db = Database::getInstance(); $pdo = $db->getConnection(); } catch (Exception $e) { echo json_encode(['error'=>'DB connection failed']); exit; }

$table = $_POST['table'] ?? '';
$pk = $_POST['pk'] ?? 'wr_id';

if ($table === '') { echo json_encode(['error'=>'table required']); exit; }

// Read input data (JSON or form fields)
$payload = [];
if (!empty($_POST['data'])) {
    $json = $_POST['data'];
    $payload = json_decode($json, true);
    if (!is_array($payload)) $payload = [];
} else {
    $payload = $_POST;
    unset($payload['table'], $payload['pk']);
}

try {
    // columns from table
    $columns = method_exists($db, 'getColumns') ? $db->getColumns($table) : [];
    if (!$columns) {
        // Fallback: DESCRIBE
        $desc = $pdo->query('DESCRIBE `'.str_replace(['`','"'],'',$table).'`');
        $columns = array_map(function($r){ return is_array($r)?$r['Field']:($r->Field??null); }, $desc->fetchAll(PDO::FETCH_ASSOC));
    }
    if (!$columns) { echo json_encode(['error'=>'failed to read table columns']); exit; }

    // Remove pk if auto increment and present; we can't easily detect auto, so just unset provided pk to be safe
    unset($payload[$pk]);

    // Filter payload to only known columns
    $data = [];
    foreach ($payload as $k=>$v) {
        if (in_array($k, $columns, true)) { $data[$k] = $v; }
    }
    if (!$data) { echo json_encode(['error'=>'no valid fields to insert']); exit; }

    // Build insert
    $fields = array_keys($data);
    $placeholders = implode(',', array_fill(0, count($fields), '?'));
    $sql = 'INSERT INTO `'.str_replace(['`','"'],'',$table).'` (`'.implode('`,`',$fields).'`) VALUES ('.$placeholders.')';
    $stmt = $pdo->prepare($sql);
    $ok = $stmt->execute(array_values($data));
    $id = $pdo->lastInsertId();

    echo json_encode(['success'=>(bool)$ok,'id'=>$id]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
