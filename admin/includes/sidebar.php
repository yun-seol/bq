<?php if (isset($auth) && $auth->isLoggedIn()): ?>
<style>
    /* Accordion Menu Styles */
    #sidebar { font-size: 14px; }
    .menu-item.has-submenu > a {
        position: relative;
        display: flex;
        align-items: center;
        padding: 0.75rem 0rem;
        color: #fff;
        text-decoration: none;
        transition: all 0.3s;
    }
    .menu-item.has-submenu > a:hover {
        background-color: rgba(255, 255, 255, 0.1);
    }
    .menu-item.has-submenu > a:after {
        content: '\f078';
        font-family: 'Font Awesome 5 Free';
        font-weight: 900;
        position: absolute;
        right: 1.5rem;
        transition: transform 0.3s;
        font-size: 0.75rem;
    }
    .menu-item.has-submenu.open > a:after {
        transform: rotate(180deg);
    }
    .submenu {
        max-height: 500px;
        overflow: hidden;
        transition: max-height 0.3s ease-out;
        background-color: rgba(0, 0, 0, 0.1);
    }
    .submenu a {
        padding: 0.5rem 1.5rem 0.5rem 0.5rem !important;
        font-size: 0.9em;
        display: block;
        color: #e2e8f0;
        text-decoration: none;
        transition: all 0.2s;
    }
    .submenu a:hover {
        background-color: rgba(255, 255, 255, 0.1);
        color: #fff;
    }
    .menu-item.active > a,
    .submenu a.active {
        background-color: #4f46e5;
        color: white;
    }
</style>

<div id="sidebar" class="sidebar bg-indigo-800 text-white w-64 min-h-screen fixed">
    <div class="p-4">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold">식물원 관리자</h1>

        </div>
        
        <!-- User Profile -->
        <?php
            // 현재 사용자 객체/배열 모두 지원
            $__user = isset($currentUser) ? $currentUser : (isset($auth) ? $auth->user() : null);
            if (is_array($__user)) { $__user = (object)$__user; }
            $__uname = $__user->username ?? '';
            $__email = $__user->email ?? '';
            $__initial = $__uname !== '' ? strtoupper(substr($__uname, 0, 1)) : 'U';
        ?>
        <div class="mt-6 flex items-center px-2">
            <div class="h-10 w-10 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold">
                <?php echo $__initial; ?>
            </div>
            <div class="ml-3">
                <p class="text-sm font-medium"><?php echo htmlspecialchars($__uname); ?></p>
                <p class="text-xs text-indigo-200"><?php echo htmlspecialchars($__email); ?></p>
            </div>
        </div>
        <div class="mt-6 flex items-center px-2">
            <a href="<?php echo BASE_URL; ?>/logout.php" class="flex items-center px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700">
                <i class="fas fa-sign-out-alt mr-2"></i>
                <span>로그아웃</span>
            </a>
        </div>
    </div>
    
    <!-- Navigation -->
    <nav class="mt-2">
        <ul class="space-y-1">
            <!-- Dashboard -->
            <li class="menu-item <?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>">
                <a href="index.php">
                    <i class="fas fa-tachometer-alt w-5 mr-3 text-center"></i>
                    <span>대시보드</span>
                </a>
            </li>
            <?php if (isset($auth) && (($auth->user()->role ?? '') === 'super')): ?>

            <!-- Education Programs Management -->
            <li class="menu-item <?php echo (strpos($currentPage, 'edu/') === 0 || $currentPage == 'edu/manage') ? 'active' : ''; ?>">
                <a href="?page=edu/manage">
                    <i class="fas fa-chalkboard-teacher w-5 mr-3 text-center"></i>
                    <span>교육프로그램 관리</span>
                </a>
            </li>
            <?php endif; ?>
            <!-- Plants Encyclopedia Management -->
            <li class="menu-item <?php echo (strpos($currentPage, 'plants/') === 0 || $currentPage == 'plants/manage') ? 'active' : ''; ?>">
                <a href="?page=plants/manage">
                    <i class="fas fa-seedling w-5 mr-3 text-center"></i>
                    <span>식물도감 관리</span>
                </a>
            </li>
            <!-- Reservation Management (Group) -->
            <?php $isResv = (strpos($currentPage, 'reservation/') === 0); ?>
            <li class="menu-item has-submenu <?php echo $isResv ? 'active open' : ''; ?>">
                <a href="?page=reservation/group/manage">
                    <i class="fas fa-users w-5 mr-3 text-center"></i>
                    <span>예약 관리</span>
                </a>
                <div class="submenu" style="<?php echo $isResv ? 'max-height:none;' : ''; ?>">
                    <a href="?page=reservation/group/manage" class="<?php echo ($currentPage == 'reservation/group/manage') ? 'active' : ''; ?>">
                        <i class="far fa-circle w-5 mr-3 text-center"></i>단체예약 현황
                    </a>
                    <?php if (isset($auth) && (($auth->user()->role ?? '') === 'super')): ?>
                    <a href="?page=reservation/group/holidays" class="<?php echo ($currentPage == 'reservation/group/holidays') ? 'active' : ''; ?>">
                        <i class="far fa-circle w-5 mr-3 text-center"></i>휴일 설정
                    </a>


                    <a href="?page=reservation/group/timeslots" class="<?php echo ($currentPage == 'reservation/group/timeslots') ? 'active' : ''; ?>">
                        <i class="far fa-circle w-5 mr-3 text-center"></i>회차 관리
                    </a>
                    <a href="?page=reservation/group/status" class="<?php echo ($currentPage == 'reservation/group/status') ? 'active' : ''; ?>">
                        <i class="far fa-circle w-5 mr-3 text-center"></i>예약 상태 확인
                    </a>
                    <?php endif; ?>
                </div>
            </li>
            
            <!-- Menu Management (link to manage) -->
            <?php if (isset($auth) && (($auth->user()->role ?? '') === 'super')): ?>
            <li class="menu-item <?php echo ($currentPage == 'menu/manage') ? 'active' : ''; ?>">
                <a href="?page=menu/manage">
                    <i class="fas fa-bars w-5 mr-3 text-center"></i>
                    <span>메뉴 관리</span>
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Board Management (list-first, no submenu) -->
            <?php if (isset($auth) && (($auth->user()->role ?? '') === 'super')): ?>
            <li class="menu-item <?php echo ($currentPage == 'board/list') ? 'active' : ''; ?>">
                <a href="?page=board/list">
                    <i class="fas fa-newspaper w-5 mr-3 text-center"></i>
                    <span>게시판 관리</span>
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Posts Management (with submenu of boards) -->
            <?php
            // Load boards list for submenu (best-effort)
            $boardsList = [];
            try {
                if (!class_exists('Database')) {
                    require_once __DIR__ . '/../config/Database.php';
                    require_once __DIR__ . '/../config/config.php';
                }
                $dbi = Database::getInstance();
                $pdo_i = $dbi->getConnection();
                $cfgTbl = (defined('BOARD_PREFIX') ? BOARD_PREFIX : (defined('DB_PREFIX') ? DB_PREFIX : '')) . 'board_config';
                $stb = $pdo_i->query("SELECT id, name, table_name FROM `{$cfgTbl}` WHERE is_active = 1 ORDER BY id DESC");
                if ($stb) { $boardsList = $stb->fetchAll(PDO::FETCH_ASSOC) ?: []; }
            } catch (Throwable $e) {
                $boardsList = [];
            }
            $isManage = ($currentPage == 'board/manage');
            ?>
            <li class="menu-item has-submenu <?php echo $isManage ? 'active open' : ''; ?>">
                <a href="?page=board/manage">
                    <i class="fas fa-file-alt w-5 mr-3 text-center"></i>
                    <span>게시물 관리</span>
                </a>
                <div class="submenu" style="<?php echo $isManage ? 'max-height:none;' : ''; ?>">
                    <?php if (!empty($boardsList)): ?>
                        <?php foreach ($boardsList as $bd): ?>
                            <a href="?page=board/manage&amp;table=<?php echo htmlspecialchars($bd['table_name'], ENT_QUOTES); ?>" class="<?php echo (isset($_GET['table']) && $_GET['table'] === $bd['table_name']) ? 'active' : ''; ?>">
                                <i class="far fa-circle w-5 mr-3 text-center"></i>
                                <?php echo htmlspecialchars($bd['name'] . ' (' . $bd['table_name'] . ')', ENT_QUOTES); ?>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <a href="?page=board/list"><i class="far fa-circle w-5 mr-3 text-center"></i>게시판을 먼저 생성하세요</a>
                    <?php endif; ?>
                </div>
            </li>
            
            <!-- Event Management (no submenu) -->
            <li class="menu-item <?php echo ($currentPage == 'event/list') ? 'active' : ''; ?>">
                <a href="?page=event/list">
                    <i class="fas fa-calendar-alt w-5 mr-3 text-center"></i>
                    <span>이벤트 관리</span>
                </a>
            </li>
            
            <!-- Broadcasting Management -->
            <li class="menu-item <?php echo (strpos($currentPage, 'message') === 0) ? 'active' : ''; ?>">
                <a href="?page=message/list">
                    <i class="fas fa-broadcast-tower w-5 mr-3 text-center"></i>
                    <span>원내 방송 관리</span>
                </a>
            </li>

            <!-- Popup Management -->
            <li class="menu-item <?php echo (strpos($currentPage, 'popup') === 0) ? 'active' : ''; ?>">
                <a href="?page=popup/list">
                    <i class="fas fa-window-restore w-5 mr-3 text-center"></i>
                    <span>팝업 관리</span>
                </a>
            </li>
            <?php if (isset($auth) && (($auth->user()->role ?? '') === 'super')): ?>
            <!-- Main Image Management -->
            <li class="menu-item <?php echo (strpos($currentPage, 'main-image') === 0) ? 'active' : ''; ?>">
                <a href="?page=main-image/list">
                    <i class="fas fa-image w-5 mr-3 text-center"></i>
                    <span>메인이미지 관리 (Hero)</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (isset($auth) && (($auth->user()->role ?? '') === 'super')): ?>

            <!-- Banner Management (no submenu, list as gallery type) -->
            <li class="menu-item <?php echo ($currentPage == 'banner/list') ? 'active' : ''; ?>">
                <a href="?page=banner/list">
                    <i class="fas fa-images w-5 mr-3 text-center"></i>
                    <span>배너 관리</span>
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Statistics (link to list: year/month/day filters inside page) -->
            <li class="menu-item <?php echo ($currentPage == 'statistics/list') ? 'active' : ''; ?>">
                <a href="?page=statistics/list">
                    <i class="fas fa-chart-line w-5 mr-3 text-center"></i>
                    <span>접속 통계</span>
                </a>
            </li>
            
            <!-- User Votes Statistics -->
            <li class="menu-item <?php echo ($currentPage == 'uservotes') ? 'active' : ''; ?>">
                <a href="?page=uservotes">
                    <i class="fas fa-star w-5 mr-3 text-center"></i>
                    <span>사용자 평가</span>
                </a>
            </li>
            
            <!-- Admin Management (single link to admins list) -->

            <?php if (isset($auth) && (($auth->user()->role ?? '') === 'super')): ?>           
                <li class="menu-item <?php echo ($currentPage == 'admins') ? 'active' : ''; ?>">
                <a href="?page=admins">
                    <i class="fas fa-users-cog w-5 mr-3 text-center"></i>
                    <span>관리자</span>
                </a>
            </li>
            <?php endif; ?>
    </nav>
</div>

<!-- Toggle Sidebar Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle sidebar
    const toggleSidebar = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    
    if (toggleSidebar && sidebar && mainContent) {
        toggleSidebar.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
            
            // Save sidebar state
            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', isCollapsed);
        });
        
        // Load saved sidebar state
        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (isCollapsed) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
        }
    }
    
    // Initialize all submenus as expanded
    const menuItems = document.querySelectorAll('.menu-item.has-submenu');
    
    menuItems.forEach(item => {
        const submenu = item.querySelector('.submenu');
        // Ensure all submenus are visible
        item.classList.add('open');
        if (submenu) {
            submenu.style.maxHeight = 'none';
        }
        
        // Remove click handler that toggles submenus
        const link = item.querySelector('a');
        if (link) {
            link.onclick = null;
        }
    });
    
    // Keep submenu open when clicking inside
    document.querySelectorAll('.submenu').forEach(menu => {
        menu.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });
});
</script>
<?php endif; ?>
