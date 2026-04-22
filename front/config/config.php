<?php
/**
 * Admin configuration for database connection
 *
 * 환경변수 또는 상수로 DB 접속 정보를 설정합니다.
 * 이 파일은 반드시 서버에 맞게 편집하세요.
 */

// 1) 환경변수에서 불러오기 (있으면 우선 사용)
$envHost = getenv('DB_HOST') ?: 'localhost';
$envName = getenv('DB_NAME') ?: 'plant';
$envUser = getenv('DB_USER') ?: 'plant';
$envPass = getenv('DB_PASS') ?: 'plant';
$envPort = getenv('DB_PORT') ?: '3306';
$envCharset = getenv('DB_CHARSET') ?: 'utf8mb4';

// 2) 상수로 직접 설정 (이미 알려주신 DB 계정이 있다면 여기에 기입하세요)
// 예시)
// define('DB_HOST', '127.0.0.1');
// define('DB_NAME', 'mydb');
// define('DB_USER', 'myuser');
// define('DB_PASS', 'mypassword');
// define('DB_PORT', '3306');
// define('DB_CHARSET', 'utf8mb4');

// 이미 정의되어 있지 않다면 환경변수 값으로 정의
if (!defined('DB_HOST')) define('DB_HOST', $envHost);
if (!defined('DB_NAME')) define('DB_NAME', $envName);
if (!defined('DB_USER')) define('DB_USER', $envUser);
if (!defined('DB_PASS')) define('DB_PASS', $envPass);
if (!defined('DB_PORT')) define('DB_PORT', $envPort);
if (!defined('DB_CHARSET')) define('DB_CHARSET', $envCharset);

// 기본 타임존
if (!defined('APP_TIMEZONE')) define('APP_TIMEZONE', 'Asia/Seoul');

// 테이블 프리픽스 (DB 스키마의 테이블명이 `botanical_`로 시작하므로 기본값을 설정)
if (!defined('DB_PREFIX')) define('DB_PREFIX', 'botanical_');

// 게시판 및 CMS에서 사용할 프리픽스 별칭 (필요 시 DB_PREFIX와 다르게 운영 가능)
if (!defined('BOARD_PREFIX')) define('BOARD_PREFIX', DB_PREFIX);

// 게시판 실제 테이블명(필요 시 환경/서버별로 재정의 가능)
if (!defined('BOARD_TABLE_NEWS')) define('BOARD_TABLE_NEWS', DB_PREFIX . 'notice_board');
if (!defined('BOARD_TABLE_ANNOUNCEMENT')) define('BOARD_TABLE_ANNOUNCEMENT', DB_PREFIX . 'announcement_board');


// API Key for authentication
define('API_KEY', 'your_api_key_here'); // Replace with your actual API key

// Other configurations
define('SITE_URL', 'http://bq.phsusul.kr/front'); // Base URL of the site
define('UPLOAD_PATH', '/home/plant/html/admin/uploads/'); // Path for file uploads
define('MAX_FILE_SIZE', 100 * 1024 * 1024); // Max file size in bytes (10MB)

// Error reporting (set to 0 for production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// -------- URL 기반 페이지 인식 코드 초기화 (1/2뎁스) ---------
if (!function_exists('init_first_depth_code3')) { // 과거 호환: 함수명을 유지하되 2뎁스까지 계산
    function init_first_depth_code3(): void {
        try {
            // front/config Database 사용
            require_once __DIR__ . '/Database.php';
            $pdo = Database::getInstance()->getConnection();

            $pathOnly = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $p = rtrim($pathOnly, '/');

            // 1) 정확히 일치하는 메뉴 URL 우선 탐색
            $st = $pdo->prepare("SELECT mn_code, mn_url FROM botanical_menus WHERE mn_visible=1 AND mn_url = ? ORDER BY mn_level ASC LIMIT 1");
            $st->execute([$pathOnly]);
            $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;

            // 2) 없으면 전체 메뉴에서 가장 긴 prefix 매칭
            if (!$row) {
                $sqlAll = "SELECT mn_code, mn_url FROM botanical_menus WHERE mn_visible=1";
                $all = $pdo->query($sqlAll)->fetchAll(PDO::FETCH_ASSOC) ?: [];
                $best = null; $bestLen = -1;
                foreach ($all as $r) {
                    $url = trim((string)($r['mn_url'] ?? ''));
                    if ($url === '') continue;
                    $u = rtrim(parse_url($url, PHP_URL_PATH) ?: $url, '/');
                    if ($u === '') continue;
                    if ($p === $u || strpos($p, $u . '/') === 0) {
                        $len = strlen($u);
                        if ($len > $bestLen) { $best = $r; $bestLen = $len; }
                    }
                }
                if ($best) { $row = $best; }
            }

            // 3) 코드 보정 및 전역 주입 (6자리 기준)
            if ($row && isset($row['mn_code'])) {
                $digits = preg_replace('/[^0-9]/', '', (string)$row['mn_code']);
                if ($digits !== '') {
                    $full6 = str_pad(substr($digits, 0, 6), 6, '0', STR_PAD_RIGHT); // 부족하면 뒤 0으로 채움
                    $depth1 = substr($full6, 0, 3);
                    $depth2 = substr($full6, 3, 3);

                    $GLOBALS['FULL_CODE6'] = $full6;
                    $GLOBALS['FIRST_DEPTH_CODE3'] = $depth1;
                    $GLOBALS['SECOND_DEPTH_CODE3'] = $depth2;

                    if (!isset($FIRST_DEPTH_CODE3)) { $FIRST_DEPTH_CODE3 = $depth1; }
                    if (!isset($SECOND_DEPTH_CODE3)) { $SECOND_DEPTH_CODE3 = $depth2; }
                }
            }
        } catch (Throwable $e) {
            // 조용히 무시 (프론트 동작 방해 금지)
        }
    }
}
// 아직 설정되지 않았다면 초기화 수행 (전역 FIRST_DEPTH_CODE3 보장)
if (!isset($GLOBALS['FIRST_DEPTH_CODE3'])) {
    init_first_depth_code3();
}
// 심볼 변수와 전역 동기화 (템플릿에서 $FIRST_DEPTH_CODE3 직접 사용 가능하게)
if (!isset($FIRST_DEPTH_CODE3) && isset($GLOBALS['FIRST_DEPTH_CODE3'])) {
    $FIRST_DEPTH_CODE3 = $GLOBALS['FIRST_DEPTH_CODE3'];
}
if (!isset($SECOND_DEPTH_CODE3) && isset($GLOBALS['SECOND_DEPTH_CODE3'])) {
    $SECOND_DEPTH_CODE3 = $GLOBALS['SECOND_DEPTH_CODE3'];
}
