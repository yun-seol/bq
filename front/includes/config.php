<?php
/**
 * 식물원 웹사이트 설정 파일
 * Site Configuration and Helper Functions
 */

// 세션 시작
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 에러 리포팅 설정 (개발 환경에서만 활성화)
if ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '.local') !== false) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    define('DEBUG_MODE', true);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    define('DEBUG_MODE', false);
}

// 사이트 기본 상수
define('SITE_NAME', '포항 환호공원 식물원');
define('SITE_DESCRIPTION', '자연과 함께하는 특별한 공간, 포항 환호공원 식물원에서 다양한 식물들과 만나보세요.');
define('SITE_KEYWORDS', '식물원, 정원, 자연, 체험, 교육, 포항 환호공원 식물원, 식물, 꽃, 나무');
define('SITE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']);
define('SITE_PATH', dirname($_SERVER['SCRIPT_NAME']));
define('SITE_EMAIL', 'info@shinsegae-garden.com');
define('SITE_PHONE', '02-1234-5678');

// 파일 경로 상수
define('ROOT_PATH', dirname(dirname(__DIR__)));
define('FRONT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', FRONT_PATH . '/includes');
define('ASSETS_PATH', FRONT_PATH . '/assets');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');

// URL 경로 상수
define('BASE_URL', SITE_URL . SITE_PATH);
// If the current script base path already ends with '/front', FRONT_URL should equal BASE_URL.
// Otherwise, append '/front' to support running index at site root.
$__path_base = rtrim(SITE_PATH, '/');
$__ends_with_front = (substr($__path_base, -6) === '/front');
define('FRONT_URL', $__ends_with_front ? BASE_URL : (rtrim(BASE_URL, '/') . '/front'));
define('ASSETS_URL', rtrim(FRONT_URL, '/') . '/assets');
define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');
define('IMG_URL', ASSETS_URL . '/images');
define('UPLOADS_URL', BASE_URL . '/uploads');

// 데이터베이스 설정 (향후 사용을 위해 준비)
define('DB_HOST', 'localhost');
define('DB_NAME', 'plant');
define('DB_USER', 'plant');
define('DB_PASS', 'plant');
define('DB_CHARSET', 'utf8mb4');

if (!defined('DB_PREFIX')) {
    define('DB_PREFIX', 'botanical_');
}
if (!defined('BOARD_PREFIX')) {
    define('BOARD_PREFIX', DB_PREFIX);
}

// 게시판 실제 테이블명 상수 (환경별 커스터마이즈 가능)
if (!defined('BOARD_TABLE_NEWS')) {
    define('BOARD_TABLE_NEWS', DB_PREFIX . 'notice_board');
}
if (!defined('BOARD_TABLE_ANNOUNCEMENT')) {
    define('BOARD_TABLE_ANNOUNCEMENT', DB_PREFIX . 'announcement_board');
}

// 페이지 설정
define('DEFAULT_PAGE_SIZE', 12);
define('MAX_UPLOAD_SIZE', 500 * 1024 * 1024); // 5MB

/**
 * 헬퍼 함수들
 */

/**
 * 현재 페이지 ID 가져오기
 */
function getCurrentPageId() {
    $script_name = $_SERVER['SCRIPT_NAME'];
    $request_uri = $_SERVER['REQUEST_URI'];
    
    // URL에서 쿼리 스트링 제거
    $path = strtok($request_uri, '?');
    
    // 루트 경로 처리
    if ($path === '/' || $path === '/index.php') {
        return 'home';
    }
    
    // 경로를 분석하여 페이지 ID 결정
    $path_parts = explode('/', trim($path, '/'));
    
    if (count($path_parts) >= 1) {
        $section = $path_parts[0];
        
        // 섹션별 처리
        switch ($section) {
            case 'intro':
                if (count($path_parts) > 1) {
                    $page = str_replace('.php', '', $path_parts[1]);
                    return "intro-{$page}";
                }
                return 'intro';
            case 'plants':
                if (count($path_parts) > 1) {
                    $page = str_replace('.php', '', $path_parts[1]);
                    return "plants-{$page}";
                }
                return 'plants';
            case 'programs':
                if (count($path_parts) > 1) {
                    $page = str_replace('.php', '', $path_parts[1]);
                    return "programs-{$page}";
                }
                return 'programs';
            case 'notice':
                if (count($path_parts) > 1) {
                    $page = str_replace('.php', '', $path_parts[1]);
                    return "notice-{$page}";
                }
                return 'notice';
            case 'reservation':
                if (count($path_parts) > 1) {
                    $page = str_replace('.php', '', $path_parts[1]);
                    return "reservation-{$page}";
                }
                return 'reservation';
            default:
                return $section;
        }
    }
    
    return 'home';
}

/**
 * 페이지 제목 생성
 */
function getPageTitle($custom_title = '') {
    if (!empty($custom_title)) {
        return $custom_title . ' | ' . SITE_NAME;
    }
    
    $page_id = getCurrentPageId();
    global $site_navigation;
    
    // 페이지별 제목 매핑
    $titles = [
        'home' => SITE_NAME,
        'intro' => '식물원 소개',
        'intro-about' => '식물원 소개',
        'intro-history' => '연혁',
        'intro-facilities' => '시설안내',
        'intro-directions' => '오시는 길',
        'plants' => '식물정보',
        'plants-database' => '식물도감',
        'plants-seasonal' => '계절별 식물',
        'plants-care' => '식물관리법',
        'plants-indoor' => '실내정원',
        'programs' => '체험프로그램',
        'programs-education' => '교육프로그램',
        'programs-workshop' => '워크숍',
        'programs-events' => '특별행사',
        'notice' => '소식',
        'notice-news' => '공지사항',
        'notice-events' => '이벤트',
        'notice-gallery' => '갤러리',
        'reservation' => '예약',
        'reservation-visit' => '관람예약',
        'reservation-program' => '프로그램예약',
        'reservation-group' => '단체예약'
    ];
    
    $title = $titles[$page_id] ?? SITE_NAME;
    
    if ($page_id !== 'home') {
        $title .= ' | ' . SITE_NAME;
    }
    
    return $title;
}

/**
 * 현재 페이지가 활성화되어 있는지 확인
 */
function isCurrentPage($page_id) {
    $current_page = getCurrentPageId();
    return $current_page === $page_id || strpos($current_page, $page_id . '-') === 0;
}

/**
 * URL 생성 헬퍼
 */
function url($path = '') {
    if ($path === '' || $path === '/') {
        return rtrim(BASE_URL, '/') . '/';
    }
    // External absolute URL
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        return $path;
    }
    // /front로 시작하는 경로는 /로 변경 (nginx 설정 변경으로 인해)
    if (strpos($path, '/front/') === 0) {
        $path = substr($path, 6); // '/front' 제거
    }
    // Site-root absolute path: prefix with SITE_URL to avoid double BASE_URL when BASE_URL already includes '/front'
    if ($path[0] === '/') {
        return rtrim(SITE_URL, '/') . $path;
    }
    // Relative path from current BASE_URL
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * 자산 URL 생성
 */
function asset($path) {
    return ASSETS_URL . '/' . ltrim($path, '/');
}

/**
 * 이미지 URL 생성
 */
function img($path) {
    return IMG_URL . '/' . ltrim($path, '/');
}

/**
 * CSS 파일 로드
 */
function css($files) {
    if (!is_array($files)) {
        $files = [$files];
    }
    
    $output = '';
    foreach ($files as $file) {
        $url = CSS_URL . '/' . ltrim($file, '/');
        if (!pathinfo($file, PATHINFO_EXTENSION)) {
            $url .= '.css';
        }
        $output .= '<link rel="stylesheet" href="' . $url . '">' . "\n";
    }
    
    return $output;
}

/**
 * JavaScript 파일 로드
 */
function js($files, $defer = false) {
    if (!is_array($files)) {
        $files = [$files];
    }
    
    $output = '';
    $defer_attr = $defer ? ' defer' : '';
    
    foreach ($files as $file) {
        $url = JS_URL . '/' . ltrim($file, '/');
        if (!pathinfo($file, PATHINFO_EXTENSION)) {
            $url .= '.js';
        }
        $output .= '<script src="' . $url . '"' . $defer_attr . '></script>' . "\n";
    }
    
    return $output;
}

/**
 * 안전한 출력을 위한 이스케이프 함수
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * 날짜 포맷 함수
 */
function formatDate($date, $format = 'Y.m.d') {
    if (is_string($date)) {
        $date = strtotime($date);
    }
    return date($format, $date);
}

/**
 * 한국어 날짜 포맷
 */
function formatKoreanDate($date) {
    if (is_string($date)) {
        $date = strtotime($date);
    }
    return date('Y년 m월 d일', $date);
}

/**
 * 문자열 자르기 (한글 지원)
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length, 'UTF-8') . $suffix;
}

/**
 * 페이지네이션 생성
 */
function generatePagination($current_page, $total_pages, $base_url, $query_params = []) {
    if ($total_pages <= 1) {
        return '';
    }
    
    $output = '<div class="pagination">';
    
    // 이전 페이지
    if ($current_page > 1) {
        $prev_params = array_merge($query_params, ['page' => $current_page - 1]);
        $prev_url = $base_url . '?' . http_build_query($prev_params);
        $output .= '<a href="' . $prev_url . '" class="page-button">&laquo; 이전</a>';
    }
    
    // 페이지 번호들
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);
    
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $current_page) {
            $output .= '<span class="page-button active">' . $i . '</span>';
        } else {
            $page_params = array_merge($query_params, ['page' => $i]);
            $page_url = $base_url . '?' . http_build_query($page_params);
            $output .= '<a href="' . $page_url . '" class="page-button">' . $i . '</a>';
        }
    }
    
    // 다음 페이지
    if ($current_page < $total_pages) {
        $next_params = array_merge($query_params, ['page' => $current_page + 1]);
        $next_url = $base_url . '?' . http_build_query($next_params);
        $output .= '<a href="' . $next_url . '" class="page-button">다음 &raquo;</a>';
    }
    
    $output .= '</div>';
    
    return $output;
}

/**
 * 브레드크럼 생성
 */
function generateBreadcrumb() {
    global $site_navigation;
    $page_id = getCurrentPageId();
    
    $breadcrumb = ['<a href="' . url('/') . '">홈</a>'];
    
    // 현재 페이지 정보 찾기
    foreach ($site_navigation as $section_key => $section) {
        if ($page_id === $section_key || strpos($page_id, $section_key . '-') === 0) {
            $breadcrumb[] = '<a href="' . url($section['url']) . '">' . e($section['title']) . '</a>';
            
            // 서브 페이지 확인
            if (isset($section['children']) && strpos($page_id, $section_key . '-') === 0) {
                $sub_page_id = str_replace($section_key . '-', '', $page_id);
                foreach ($section['children'] as $child_key => $child) {
                    if ($child_key === $sub_page_id) {
                        $breadcrumb[] = '<span>' . e($child['title']) . '</span>';
                        break;
                    }
                }
            }
            break;
        }
    }
    
    return '<div class="breadcrumb">' . implode(' &gt; ', $breadcrumb) . '</div>';
}

/**
 * 메타 태그 생성
 */
function generateMetaTags($title = '', $description = '', $keywords = '', $image = '') {
    $title = !empty($title) ? $title : getPageTitle();
    $description = !empty($description) ? $description : SITE_DESCRIPTION;
    $keywords = !empty($keywords) ? $keywords : SITE_KEYWORDS;
    $image = !empty($image) ? $image : img('og-image.jpg');
    $url = SITE_URL . $_SERVER['REQUEST_URI'];
    
    $meta = '';
    $meta .= '<meta name="description" content="' . e($description) . '">' . "\n";
    $meta .= '<meta name="keywords" content="' . e($keywords) . '">' . "\n";
    $meta .= '<meta name="author" content="' . e(SITE_NAME) . '">' . "\n";
    
    // Open Graph tags
    $meta .= '<meta property="og:title" content="' . e($title) . '">' . "\n";
    $meta .= '<meta property="og:description" content="' . e($description) . '">' . "\n";
    $meta .= '<meta property="og:image" content="' . $image . '">' . "\n";
    $meta .= '<meta property="og:url" content="' . $url . '">' . "\n";
    $meta .= '<meta property="og:type" content="website">' . "\n";
    $meta .= '<meta property="og:site_name" content="' . e(SITE_NAME) . '">' . "\n";
    
    // Twitter Card tags
    $meta .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
    $meta .= '<meta name="twitter:title" content="' . e($title) . '">' . "\n";
    $meta .= '<meta name="twitter:description" content="' . e($description) . '">' . "\n";
    $meta .= '<meta name="twitter:image" content="' . $image . '">' . "\n";
    
    return $meta;
}

/**
 * JSON-LD 구조화 데이터 생성
 */
function generateJsonLd() {
    $json_ld = [
        "@context" => "https://schema.org",
        "@type" => "TouristAttraction",
        "name" => SITE_NAME,
        "description" => SITE_DESCRIPTION,
        "url" => SITE_URL,
        "telephone" => SITE_PHONE,
        "email" => SITE_EMAIL,
        "address" => [
            "@type" => "PostalAddress",
            "addressCountry" => "KR",
            "addressLocality" => "서울특별시"
        ],
        "openingHoursSpecification" => [
            "@type" => "OpeningHoursSpecification",
            "dayOfWeek" => [
                "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"
            ],
            "opens" => "09:00",
            "closes" => "18:00"
        ]
    ];
    
    return '<script type="application/ld+json">' . json_encode($json_ld, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
}

/**
 * 데이터베이스 연결 함수 (향후 사용)
 */
function getDbConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (DEBUG_MODE) {
                throw new Exception('Database connection failed: ' . $e->getMessage());
            } else {
                error_log('Database connection failed: ' . $e->getMessage());
                throw new Exception('데이터베이스 연결에 실패했습니다.');
            }
        }
    }
    
    return $pdo;
}

// 전역 변수로 네비게이션 구조 사용 가능하게 설정
$GLOBALS['site_navigation'] = $site_navigation;

// 타임존 설정
date_default_timezone_set('Asia/Seoul');

// UTF-8 인코딩 설정
mb_internal_encoding('UTF-8');
mb_http_output('UTF-8');

// 보안 헤더 설정
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
}

?>