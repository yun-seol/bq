<?php
// Boards Config API (Admin)
// POST: create board config
// TODO: add GET/PUT/DELETE as needed

// Path fix: this API lives in /admin/api/boards, Database.php is in /admin/config
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>'DB connection failed']);
    exit;
}

// 공통: 설정 테이블명과 유틸
// 신 규칙: 설정 테이블은 BOARD_PREFIX . 'board_config'
$CFG_TABLE = (defined('BOARD_PREFIX') ? BOARD_PREFIX : (defined('DB_PREFIX') ? DB_PREFIX : '')) . 'board_config';

// Schema creation endpoint (생성형): POST action=create_schema&table={table_name}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_schema') {
    $table = trim($_POST['table'] ?? '');
    if ($table === '') { echo json_encode(['success'=>false,'message'=>'table required']); exit; }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) { echo json_encode(['success'=>false,'message'=>'invalid table name']); exit; }
    try {
        $base = (defined('BOARD_PREFIX') ? BOARD_PREFIX : '') . preg_replace('/[^a-zA-Z0-9_]/','',$table) . '_';
        $boardTbl = $base . 'board';
        $imgTbl = $base . 'images';
        $fileTbl = $base . 'files';
        $cmtTbl = $base . 'comment';

        // 1) main board table (공통 스키마)
        $pdo->exec("CREATE TABLE IF NOT EXISTS `$boardTbl` (
          id INT AUTO_INCREMENT PRIMARY KEY,
          subject VARCHAR(255) NOT NULL,
          name VARCHAR(128) NOT NULL,
          content MEDIUMTEXT NOT NULL,
          image_count INT NOT NULL DEFAULT 0,
          file_count INT NOT NULL DEFAULT 0,
          view_count INT NOT NULL DEFAULT 0,
          author VARCHAR(128) NOT NULL,
          status ENUM('published','draft','hidden') NOT NULL DEFAULT 'published',
          updated_at DATETIME NULL,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          ext1 VARCHAR(255) NULL,
          ext2 VARCHAR(255) NULL,
          ext3 VARCHAR(255) NULL,
          ext4 VARCHAR(255) NULL,
          ext5 VARCHAR(255) NULL,
          ext6 VARCHAR(255) NULL,
          ext7 VARCHAR(255) NULL,
          ext8 VARCHAR(255) NULL,
          ext9 VARCHAR(255) NULL,
          ext10 VARCHAR(255) NULL,
          ext11 VARCHAR(255) NULL,
          ext12 VARCHAR(255) NULL,
          ext13 VARCHAR(255) NULL,
          ext14 VARCHAR(255) NULL,
          ext15 VARCHAR(255) NULL,
          ext16 VARCHAR(255) NULL,
          ext17 VARCHAR(255) NULL,
          ext18 VARCHAR(255) NULL,
          ext19 VARCHAR(255) NULL,
          ext20 VARCHAR(255) NULL,
          INDEX idx_status (status),
          INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // 2) images/files/comment tables per board
        $pdo->exec("CREATE TABLE IF NOT EXISTS `$imgTbl` (
          id INT AUTO_INCREMENT PRIMARY KEY,
          post_id INT NOT NULL,
          original_name VARCHAR(255) NOT NULL,
          file_path VARCHAR(512) NOT NULL,
          file_size BIGINT NOT NULL DEFAULT 0,
          width INT NULL,
          height INT NULL,
          mime_type VARCHAR(128) NULL,
          media_type ENUM('image','video','audio') NOT NULL DEFAULT 'image',
          thumbnail_path VARCHAR(512) NULL,
          is_thumbnail TINYINT(1) NOT NULL DEFAULT 0,
          video_provider VARCHAR(32) NULL,
          video_id VARCHAR(64) NULL,
          sort_order INT NOT NULL DEFAULT 0,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_post_id (post_id),
          INDEX idx_media_type (media_type),
          CONSTRAINT `fk_{$imgTbl}_post` FOREIGN KEY (post_id) REFERENCES `$boardTbl`(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `$fileTbl` (
          id INT AUTO_INCREMENT PRIMARY KEY,
          post_id INT NOT NULL,
          original_name VARCHAR(255) NOT NULL,
          file_path VARCHAR(512) NOT NULL,
          file_size BIGINT NOT NULL DEFAULT 0,
          mime_type VARCHAR(128) NULL,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_post_id (post_id),
          CONSTRAINT `fk_{$fileTbl}_post` FOREIGN KEY (post_id) REFERENCES `$boardTbl`(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `$cmtTbl` (
          id INT AUTO_INCREMENT PRIMARY KEY,
          post_id INT NOT NULL,
          parent_id INT NULL,
          username VARCHAR(100) DEFAULT NULL,
          content TEXT NOT NULL,
          is_secret TINYINT(1) NOT NULL DEFAULT 0,
          status ENUM('publish','pending','spam','trash') NOT NULL DEFAULT 'publish',
          ip_address VARCHAR(45) DEFAULT NULL,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at DATETIME DEFAULT NULL,
          INDEX idx_post_id (post_id),
          INDEX idx_parent_id (parent_id),
          INDEX idx_status (status),
          CONSTRAINT `fk_{$cmtTbl}_post` FOREIGN KEY (post_id) REFERENCES `$boardTbl`(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        echo json_encode(['success'=>true,'message'=>'schema created/ensured','table'=>$boardTbl]);
    } catch (Exception $e) {
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
// crude id parsing: /admin/api/boards or /admin/api/boards/{id}
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$scriptDir = dirname($_SERVER['SCRIPT_NAME']); // /admin/api/boards
$path = parse_url($requestUri, PHP_URL_PATH);
$id = null;
if (preg_match('#^' . preg_quote($scriptDir, '#') . '/?(\d+)$#', $path, $m)) {
    $id = (int)$m[1];
}
if ($id === null && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
}

if ($method === 'GET') {
    try {
        // ensure new config table exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS `$CFG_TABLE` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            table_name VARCHAR(128) NOT NULL UNIQUE,
            description TEXT,
            use_category TINYINT(1) NOT NULL DEFAULT 0,
            use_comment TINYINT(1) NOT NULL DEFAULT 0,
            use_attachment TINYINT(1) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            category_count INT NOT NULL DEFAULT 0,
            category_types TEXT,
            attachment_limit INT NOT NULL DEFAULT 0,
            use_rss TINYINT(1) NOT NULL DEFAULT 0,
            extra1 VARCHAR(255) NULL,
            extra2 VARCHAR(255) NULL,
            extra3 VARCHAR(255) NULL,
            extra4 VARCHAR(255) NULL,
            extra5 VARCHAR(255) NULL,
            extra6 VARCHAR(255) NULL,
            extra7 VARCHAR(255) NULL,
            extra8 VARCHAR(255) NULL,
            extra9 VARCHAR(255) NULL,
            extra10 VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            INDEX idx_table_name (table_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        if ($id) {
            $st = $pdo->prepare("SELECT * FROM `$CFG_TABLE` WHERE id = ?");
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) { echo json_encode(['success'=>false,'message'=>'Not found']); exit; }
            echo json_encode(['success'=>true,'data'=>$row]);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $is_active = $_GET['is_active'] ?? '';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $per_page = max(1, (int)($_GET['per_page'] ?? 10));
        $offset = ($page - 1) * $per_page;

        $where = [];$params=[];
        if ($q !== '') { $where[] = '(name LIKE ? OR table_name LIKE ? OR description LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; }
        if ($is_active !== '' && ($is_active==='0' || $is_active==='1')) { $where[] = 'is_active = ?'; $params[] = (int)$is_active; }
        $wsql = $where ? ('WHERE '.implode(' AND ',$where)) : '';

        // 기본은 신규 설정 테이블 조회
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM `$CFG_TABLE` $wsql");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        // 신규 테이블이 비어 있고, 레거시 boards_config 가 존재하면 임시 호환 조회
        $rows = [];
        if ($total === 0) {
            $legacyExists = $pdo->query("SELECT COUNT(1) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'boards_config'")->fetch(PDO::FETCH_ASSOC);
            if ((int)($legacyExists['c'] ?? 0) > 0) {
                $sqlLegacy = "SELECT * FROM boards_config $wsql ORDER BY id DESC LIMIT $per_page OFFSET $offset";
                $stL = $pdo->prepare($sqlLegacy); $stL->execute($params);
                $rows = $stL->fetchAll(PDO::FETCH_ASSOC);
                $total = (int)$pdo->query("SELECT COUNT(*) FROM boards_config $wsql" )->fetchColumn();
            }
        }
        if (!$rows) {
            $sql = "SELECT * FROM `$CFG_TABLE` $wsql ORDER BY id DESC LIMIT $per_page OFFSET $offset";
            $st = $pdo->prepare($sql); $st->execute($params);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        }

        echo json_encode(['success'=>true,'data'=>[
            'data'=>$rows,
            'pagination'=>[
                'total'=>$total,
                'per_page'=>$per_page,
                'current_page'=>$page,
            ]
        ]]);
    } catch (Exception $e) {
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = [];

    $name = trim($data['name'] ?? '');
    $table_name = trim($data['table_name'] ?? '');
    $description = trim($data['description'] ?? '');
    $use_category = (int)($data['use_category'] ?? 0);
    $use_comment = (int)($data['use_comment'] ?? 0);
    $use_attachment = (int)($data['use_attachment'] ?? 0);
    $is_active = (int)($data['is_active'] ?? 1);
    $category_count = (int)($data['category_count'] ?? 0);
    $category_types = trim($data['category_types'] ?? '');
    $attachment_limit = (int)($data['attachment_limit'] ?? 0);
    $use_rss = (int)($data['use_rss'] ?? 0);
    // extra config fields (여분필드 10개)
    $extra = [];
    for ($i=1;$i<=10;$i++) { $key = 'extra'.$i; $extra[$i] = isset($data[$key]) ? trim((string)$data[$key]) : null; }

    if ($name === '' || $table_name === '') {
        echo json_encode(['success'=>false,'message'=>'name, table_name are required']);
        exit;
    }

    // whitelist table name (영문, 숫자, 언더스코어만 허용)
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table_name)) {
        echo json_encode(['success'=>false,'message'=>'Invalid table_name']);
        exit;
    }

    try {
        // Ensure config table exists (+ extra1..extra10 columns)
        $pdo->exec("CREATE TABLE IF NOT EXISTS `$CFG_TABLE` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            table_name VARCHAR(128) NOT NULL UNIQUE,
            description TEXT,
            use_category TINYINT(1) NOT NULL DEFAULT 0,
            use_comment TINYINT(1) NOT NULL DEFAULT 0,
            use_attachment TINYINT(1) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            category_count INT NOT NULL DEFAULT 0,
            category_types TEXT,
            attachment_limit INT NOT NULL DEFAULT 0,
            use_rss TINYINT(1) NOT NULL DEFAULT 0,
            extra1 VARCHAR(255) NULL,
            extra2 VARCHAR(255) NULL,
            extra3 VARCHAR(255) NULL,
            extra4 VARCHAR(255) NULL,
            extra5 VARCHAR(255) NULL,
            extra6 VARCHAR(255) NULL,
            extra7 VARCHAR(255) NULL,
            extra8 VARCHAR(255) NULL,
            extra9 VARCHAR(255) NULL,
            extra10 VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            INDEX idx_table_name (table_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // Backward compatibility: ensure columns exist
        for ($i=1;$i<=10;$i++) {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
            $chk->execute([$CFG_TABLE, 'extra'.$i]);
            if ((int)$chk->fetchColumn() === 0) {
                $pdo->exec("ALTER TABLE `$CFG_TABLE` ADD COLUMN extra{$i} VARCHAR(255) NULL AFTER use_rss");
            }
        }

        // Insert config (with extras)
        $fields = ['name','table_name','description','use_category','use_comment','use_attachment','is_active','category_count','category_types','attachment_limit','use_rss'];
        for ($i=1;$i<=10;$i++) { $fields[] = 'extra'.$i; }
        $placeholders = rtrim(str_repeat('?,', count($fields)), ',');
        $sqlIns = 'INSERT INTO `'.$CFG_TABLE.'` ('.implode(',', $fields).') VALUES ('.$placeholders.')';
        $st = $pdo->prepare($sqlIns);
        $params = [$name,$table_name,$description,$use_category,$use_comment,$use_attachment,$is_active,$category_count,$category_types,$attachment_limit,$use_rss];
        for ($i=1;$i<=10;$i++) { $params[] = $extra[$i]; }
        $ok = $st->execute($params);

        // Create board table with base columns + 20 extra fields
        if ($ok) {
            $tblBase = (defined('BOARD_PREFIX') ? BOARD_PREFIX : '') . preg_replace('/[^a-zA-Z0-9_]/','',$table_name) . '_';
            $boardTbl = $tblBase . 'board';
            $imgTbl = $tblBase . 'images';
            $fileTbl = $tblBase . 'files';
            $cmtTbl = $tblBase . 'comment';

            $sqlCreate = "CREATE TABLE IF NOT EXISTS `$boardTbl` (
                id INT AUTO_INCREMENT PRIMARY KEY,
                subject VARCHAR(255) NOT NULL,
                name VARCHAR(128) NOT NULL,
                content MEDIUMTEXT NOT NULL,
                image_count INT NOT NULL DEFAULT 0,
                file_count INT NOT NULL DEFAULT 0,
                view_count INT NOT NULL DEFAULT 0,
                author VARCHAR(128) NOT NULL,
                status ENUM('published','draft','hidden') NOT NULL DEFAULT 'published',
                updated_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ext1 VARCHAR(255) NULL,
                ext2 VARCHAR(255) NULL,
                ext3 VARCHAR(255) NULL,
                ext4 VARCHAR(255) NULL,
                ext5 VARCHAR(255) NULL,
                ext6 VARCHAR(255) NULL,
                ext7 VARCHAR(255) NULL,
                ext8 VARCHAR(255) NULL,
                ext9 VARCHAR(255) NULL,
                ext10 VARCHAR(255) NULL,
                ext11 VARCHAR(255) NULL,
                ext12 VARCHAR(255) NULL,
                ext13 VARCHAR(255) NULL,
                ext14 VARCHAR(255) NULL,
                ext15 VARCHAR(255) NULL,
                ext16 VARCHAR(255) NULL,
                ext17 VARCHAR(255) NULL,
                ext18 VARCHAR(255) NULL,
                ext19 VARCHAR(255) NULL,
                ext20 VARCHAR(255) NULL,
                INDEX idx_status (status),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $pdo->exec($sqlCreate);

            // Create per-board image, file, and comment tables with relations
            $pdo->exec("CREATE TABLE IF NOT EXISTS `$imgTbl` (
              id INT AUTO_INCREMENT PRIMARY KEY,
              post_id INT NOT NULL,
              original_name VARCHAR(255) NOT NULL,
              file_path VARCHAR(512) NOT NULL,
              file_size BIGINT NOT NULL DEFAULT 0,
              width INT NULL,
              height INT NULL,
              mime_type VARCHAR(128) NULL,
              media_type ENUM('image','video','audio') NOT NULL DEFAULT 'image',
              thumbnail_path VARCHAR(512) NULL,
              is_thumbnail TINYINT(1) NOT NULL DEFAULT 0,
              video_provider VARCHAR(32) NULL,
              video_id VARCHAR(64) NULL,
              sort_order INT NOT NULL DEFAULT 0,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              INDEX idx_post_id (post_id),
              INDEX idx_media_type (media_type),
              CONSTRAINT `fk_{$imgTbl}_post` FOREIGN KEY (post_id) REFERENCES `$boardTbl`(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE IF NOT EXISTS `$fileTbl` (
              id INT AUTO_INCREMENT PRIMARY KEY,
              post_id INT NOT NULL,
              original_name VARCHAR(255) NOT NULL,
              file_path VARCHAR(512) NOT NULL,
              file_size BIGINT NOT NULL DEFAULT 0,
              mime_type VARCHAR(128) NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              INDEX idx_post_id (post_id),
              CONSTRAINT `fk_{$fileTbl}_post` FOREIGN KEY (post_id) REFERENCES `$boardTbl`(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE IF NOT EXISTS `$cmtTbl` (
              id INT AUTO_INCREMENT PRIMARY KEY,
              post_id INT NOT NULL,
              parent_id INT NULL,
              username VARCHAR(100) DEFAULT NULL,
              content TEXT NOT NULL,
              is_secret TINYINT(1) NOT NULL DEFAULT 0,
              status ENUM('publish','pending','spam','trash') NOT NULL DEFAULT 'publish',
              ip_address VARCHAR(45) DEFAULT NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              updated_at DATETIME DEFAULT NULL,
              INDEX idx_post_id (post_id),
              INDEX idx_parent_id (parent_id),
              INDEX idx_status (status),
              CONSTRAINT `fk_{$cmtTbl}_post` FOREIGN KEY (post_id) REFERENCES `$boardTbl`(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // Note: 관리자 메뉴 자동 등록 기능은 비활성화했습니다. 필요 시 별도 관리 화면에서 수동 추가하세요.
        }

        echo json_encode(['success'=>(bool)$ok, 'id'=>$pdo->lastInsertId(), 'table_created'=>true]);
    } catch (Exception $e) {
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
    exit;
}

if ($method === 'PUT') {
    if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID required']); exit; }
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true); if (!is_array($data)) $data=[];
    $fields = ['name','table_name','description','use_category','use_comment','use_attachment','is_active','category_count','category_types','attachment_limit','use_rss'];
    $set=[]; $params=[];
    foreach ($fields as $f) {
        if (array_key_exists($f, $data)) { $set[] = "$f = ?"; $params[] = $data[$f]; }
    }
    if (!$set) { echo json_encode(['success'=>false,'message'=>'No fields']); exit; }
    $sql = 'UPDATE `'.$CFG_TABLE.'` SET '.implode(', ',$set).', updated_at = NOW() WHERE id = ?';
    $params[] = $id;
    try { $st = $pdo->prepare($sql); $ok=$st->execute($params); echo json_encode(['success'=>(bool)$ok]); }
    catch (Exception $e){ echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
    exit;
}

if ($method === 'DELETE') {
    if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID required']); exit; }
    try { $st=$pdo->prepare('DELETE FROM `'.$CFG_TABLE.'` WHERE id = ?'); $ok=$st->execute([$id]); echo json_encode(['success'=>(bool)$ok]); }
    catch (Exception $e){ echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
    exit;
}

http_response_code(405);
echo json_encode(['success'=>false,'message'=>'Method Not Allowed']);
