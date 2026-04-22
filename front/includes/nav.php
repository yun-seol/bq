<?php
/**
 * 메인 네비게이션 컴포넌트
 * Multi-level dropdown navigation with active page highlighting and mobile hamburger menu
 */

// config.php가 로드되지 않았다면 로드
if (!defined('SITE_NAME')) {
    require_once __DIR__ . '/config.php';
}

// 현재 페이지 ID와 네비게이션 구조 가져오기
$current_page_id = getCurrentPageId();
global $site_navigation;

// DB에서 메뉴를 불러와 네비게이션 덮어쓰기 (가능한 경우)
// front includes의 DB 연결(getDbConnection)로 cms_block_menus 사용 (폴백 제거됨)
do {
    $loaded = false;
    try {
        if (function_exists('getDbConnection')) {
            $pdo = getDbConnection();
            if ($pdo instanceof PDO) {
                $siteId = isset($_COOKIE['site_id']) ? (int)$_COOKIE['site_id'] : 0;
                // site_id가 없으면 전체에서 노출 가능한 메뉴를 조회
                if ($siteId > 0) {
                    $stmt = $pdo->prepare(
                        "SELECT mn_code, mn_parent, mn_name, mn_url, mn_site, mn_rank, mn_target, mn_visible\n" .
                        "FROM botanical_menus\n" .
                        "WHERE mn_positions = 'gnb' AND mn_site = ? AND mn_visible = 1\n" .
                        "ORDER BY (CASE WHEN (mn_parent IS NULL OR mn_parent='') THEN 0 ELSE 1 END), mn_parent, mn_rank"
                    );
                    $stmt->execute([$siteId]);
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } else {
                    $stmt = $pdo->query(
                        "SELECT mn_code, mn_parent, mn_name, mn_url, mn_site, mn_rank, mn_target, mn_visible\n" .
                        "FROM botanical_menus\n" .
                        "WHERE mn_positions = 'gnb' AND mn_visible = 1\n" .
                        "ORDER BY (CASE WHEN (mn_parent IS NULL OR mn_parent='') THEN 0 ELSE 1 END), mn_parent, mn_rank"
                    );
                    $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                }

                if ($rows) {
                    $roots = [];
                    $childrenMap = [];
                    foreach ($rows as $r) {
                        $parent = trim((string)($r['mn_parent'] ?? ''));
                        if ($parent === '') {
                            $roots[] = $r;
                        } else {
                            $childrenMap[$parent][] = $r;
                        }
                    }

                    $built = [];
                    foreach ($roots as $root) {
                        $rootUrl = trim((string)($root['mn_url'] ?? ''));
                        $sectionKey = 'menu-' . $root['mn_code'];
                        // 1depth mn_code (3자리) 보존
                        $rootCodeDigits = preg_replace('/[^0-9]/', '', (string)($root['mn_code'] ?? ''));
                        $rootCode3 = $rootCodeDigits !== '' ? str_pad(substr($rootCodeDigits, 0, 3), 3, '0', STR_PAD_LEFT) : '';
                        if ($rootUrl !== '' && $rootUrl[0] === '/') {
                            $parts = explode('/', trim($rootUrl, '/'));
                            if (!empty($parts)) {
                                $candidate = $parts[0] === 'front' && isset($parts[1]) ? $parts[1] : $parts[0];
                                if (preg_match('/^[a-z0-9\-_.]+$/i', $candidate)) {
                                    $sectionKey = strtolower($candidate);
                                }
                            }
                        }

                        $section = [
                            'title' => $root['mn_name'] ?: '메뉴',
                            'url'   => $rootUrl !== '' ? $rootUrl : '/',
                            'file'  => null,
                            'code3' => $rootCode3,
                        ];

                        $children = $childrenMap[$root['mn_code']] ?? [];
                        if ($children) {
                            $section['children'] = [];
                            foreach ($children as $child) {
                                $childUrl = trim((string)($child['mn_url'] ?? ''));
                                $childKey = 'sub-' . $child['mn_code'];
                                if ($childUrl !== '') {
                                    $bn = basename(parse_url($childUrl, PHP_URL_PATH) ?: '');
                                    $bn = $bn ? preg_replace('/\.php$/i', '', $bn) : $bn;
                                    if ($bn) $childKey = strtolower($bn);
                                }
                                $section['children'][$childKey] = [
                                    'title' => $child['mn_name'] ?: '하위메뉴',
                                    'url'   => $childUrl !== '' ? $childUrl : '#',
                                    'file'  => null,
                                ];
                            }
                        }

                        $built[$sectionKey] = $section;
                    }

                    if (!empty($built)) {
                        $site_navigation = $built;
                        $GLOBALS['site_navigation'] = $site_navigation;
                        // 현재 활성 섹션의 1depth 코드(3자리) 도출하여 전역으로 노출
                        try {
                            $currentFirstDepthCode3 = '';
                            $__current_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
                            $normalize = function($p){
                                if ($p === null || $p === '') return '/';
                                $path = parse_url($p, PHP_URL_PATH);
                                if ($path === null || $path === false || $path === '') { $path = $p; }
                                if ($path[0] !== '/') { $path = '/' . $path; }
                                return rtrim($path, '/') . '/';
                            };
                            $currNorm = $normalize($__current_path);
                            foreach ($site_navigation as $secKey => $sec) {
                                $secUrl = $sec['url'] ?? '/';
                                $secNorm = $normalize($secUrl);
                                $hasChildren = isset($sec['children']) && !empty($sec['children']);
                                $isActive = ($currNorm === $secNorm) || ($hasChildren && strpos($currNorm, $secNorm) === 0);
                                if ($isActive) { $currentFirstDepthCode3 = $sec['code3'] ?? ''; break; }
                            }
                            if ($currentFirstDepthCode3 !== '') {
                                $GLOBALS['FIRST_DEPTH_CODE3'] = $currentFirstDepthCode3;
                            }
                        } catch (Throwable $__) { /* ignore */ }
                        $loaded = true;
                    } else {
                        // 폴백: 최소 기본 메뉴
                        $site_navigation = [
                            'intro' => [
                                'title' => '식물원 소개',
                                'url' => '/intro/',
                                'children' => [
                                    'guide' => ['title' => '이용 안내', 'url' => '/intro/guide/'],
                                    'about' => ['title' => '식물원 소개', 'url' => '/intro/about/'],
                                    'facilities' => ['title' => '주요시설', 'url' => '/intro/facilities/'],
                                ],
                            ],
                        ];
                        $GLOBALS['site_navigation'] = $site_navigation;
                        $loaded = true;
                    }
                }
            }
        }
    } catch (Throwable $e) {
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            error_log('Front Nav DB load (includes) error: ' . $e->getMessage());
        }
    }

    if ($loaded) { break; }
} while (false);

// 현재 URI 경로 (active 판별 강화용)
$__current_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
// 경로 비교 보조: 끝에 슬래시 통일
$__normalize_path = function($p) {
    if ($p === null || $p === '') return '/';
    $path = parse_url($p, PHP_URL_PATH);
    if ($path === null || $path === false || $path === '') {
        $path = $p;
    }
    if ($path[0] !== '/') { $path = '/' . $path; }
    return rtrim($path, '/') . '/';
};
$__curr_norm = $__normalize_path($__current_path);
?>



<nav class="header-nav" role="navigation" aria-label="메인 메뉴">
    <!-- 메인 네비게이션 메뉴 -->
    <ul class="header-nav-list" role="menubar">
        <?php foreach ((array)($site_navigation ?? []) as $section_key => $section): ?>
        <?php 
            $sec_url = $section['url'] ?? '/';
            $sec_norm = $__normalize_path($sec_url);
            $has_children = isset($section['children']) && !empty($section['children']);
            $is_active_section = isCurrentPage($section_key) || ($__curr_norm === $sec_norm) || ($has_children && strpos($__curr_norm, $sec_norm) === 0);
            $sec_scheme = parse_url($sec_url, PHP_URL_SCHEME);
            $sec_is_external = in_array(strtolower((string)$sec_scheme), ['http','https'], true);
        ?>
        <li class="nav-item <?php echo $is_active_section ? 'active' : ''; ?> <?php echo $has_children ? 'dropdown' : ''; ?>" role="none">
            <a
                href="<?php echo url($section['url']); ?>"
                class="nav-link <?php echo $has_children ? 'dropdown-toggle' : ''; ?>"
                role="menuitem"
                <?php if ($has_children): ?>
                aria-expanded="<?php echo $is_active_section ? 'true' : 'false'; ?>"
                aria-haspopup="true"
                <?php endif; ?>
                <?php if ($sec_is_external): ?>
                target="_blank" rel="noopener"
                <?php endif; ?>
            >
                <?php echo e($section['title']); ?>
            </a>
            
            <?php if ($has_children): ?>
            <!-- 드롭다운 서브메뉴 -->
            <div class="dropdown-menu" role="menu" aria-label="<?php echo e($section['title']); ?> 하위메뉴">
                <ul class="dropdown-list" role="none">
                    <?php foreach ($section['children'] as $child_key => $child): ?>
                    <?php 
                        $child_url = $child['url'] ?? '#';
                        $child_norm = $__normalize_path($child_url);
                        $is_active_child = isCurrentPage($section_key . '-' . $child_key) || ($__curr_norm === $child_norm);
                        $child_scheme = parse_url($child_url, PHP_URL_SCHEME);
                        $child_is_external = in_array(strtolower((string)$child_scheme), ['http','https'], true);
                    ?>
                    <li class="dropdown-list__item <?php echo $is_active_child ? 'active' : ''; ?>" role="none">
                        <a
                            href="<?php echo url($child['url']); ?>"
                            class="dropdown-list__link"
                            role="menuitem"
                            <?php if ($child_is_external): ?>
                            target="_blank" rel="noopener"
                            <?php endif; ?>
                        >
                            <?php echo e($child['title']); ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>
</nav>

 