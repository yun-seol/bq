<?php
/**
 * Botanical Garden Admin - Dashboard
 */

$pageTitle = '대시보드';

include __DIR__ . '/../../includes/header.php';

// Initialize defaults to avoid undefined warnings
$adminsCount = 0;
$totalPlants = 0;
$totalMembers = 0;
$recentOrders = 0;
$revenue = 0;
$recentActivities = [];
$plantCategories = [];
$popupsCount = 0;
$eventsCount = 0;
$boardsCount = 0;
 $todaysReservationsCount = 0;
 $todaysReservations = [];

// Get counts for the dashboard
try {
    $db = Database::getInstance();
    
    // Get total number of plants (status 컬럼 없이)
    try {
        $stmt = $db->query("SELECT COUNT(*) as total FROM " . DB_PREFIX . "plants");
        $totalPlants = (int)($stmt->first()->total ?? 0);
    } catch (Exception $e) {
        $totalPlants = 0;
    }
    
    // Get total number of members (status 컬럼 없이)
    try {
        $stmt = $db->query("SELECT COUNT(*) as total FROM " . DB_PREFIX . "members");
        $totalMembers = (int)($stmt->first()->total ?? 0);
    } catch (Exception $e) {
        $totalMembers = 0;
    }
    
    // [변경된 로직] 최근 활동 -> 오늘 등록한 게시글 모음
    $recentActivities = [];
    try {
        // 1. 활성 게시판 목록 조회
        $cfgTbl = (defined('BOARD_PREFIX') ? BOARD_PREFIX : (defined('DB_PREFIX') ? DB_PREFIX : '')) . 'board_config';
        $bStmt = $db->query("SELECT name, table_name FROM {$cfgTbl} WHERE is_active = 1");
        $boardsList = $bStmt->results() ?: [];
        
        // 2. 각 게시판에서 오늘 글 조회
        foreach ($boardsList as $bd) {
            $tblName = (defined('BOARD_PREFIX') ? BOARD_PREFIX : '') . $bd['table_name'] . '_board';
            try {
                // 오늘(0시 이후) 등록된 글
                $pStmt = $db->query("SELECT subject, name, created_at FROM {$tblName} WHERE created_at >= CURDATE() ORDER BY id DESC LIMIT 5");
                $posts = $pStmt->results() ?: [];
                foreach ($posts as $p) {
                    $recentActivities[] = [
                        'description' => '[' . $bd['name'] . '] ' . $p['subject'],
                        'created_at' => $p['created_at'],
                        'username' => $p['name']
                    ];
                }
            } catch (Exception $e) { continue; }
        }
        
        // 3. 최신순 정렬 및 자르기
        usort($recentActivities, function($a, $b){
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        $recentActivities = array_slice($recentActivities, 0, 10);
        
    } catch (Exception $e) {
        $recentActivities = [];
    }
    
    // Get plant categories distribution
    try {
        $stmt = $db->query("
            SELECT c.name, COUNT(p.id) as count 
            FROM " . DB_PREFIX . "plants p 
            JOIN " . DB_PREFIX . "categories c ON p.category_id = c.id 
            GROUP BY c.id, c.name 
            ORDER BY count DESC 
            LIMIT 5
        ");
        $plantCategories = $stmt->results() ?: [];
    } catch (Exception $e) {
        $plantCategories = [];
    }
    
    // Get total admins
    $stmt = $db->query("SELECT COUNT(*) as count FROM " . DB_PREFIX . "admins");
    $adminsCount = (int)($stmt->first()->count ?? 0);
    
    // Get total active popups
    $popupsCount = (int)($db->query("SELECT COUNT(*) as count FROM " . DB_PREFIX . "popups WHERE is_active = 1 AND end_date >= CURDATE()")->first()->count ?? 0);
    
    // Get upcoming events
    try {
        $eventsCount = (int)($db->query("SELECT COUNT(*) as count FROM " . DB_PREFIX . "events WHERE start_date >= CURDATE()")->first()->count ?? 0);
    } catch (Exception $e) {
        $eventsCount = 0;
    }
    
    // Get total boards
    try {
        $boardsCount = (int)($db->query("SELECT COUNT(*) as count FROM " . DB_PREFIX . "boards")->first()->count ?? 0);
    } catch (Exception $e) {
        $boardsCount = 0;
    }
    
    // Today's reservations (group reservations)
    try {
        $cnt = $db->query("SELECT COUNT(*) AS cnt FROM group_reservations WHERE reserved_date = CURDATE() AND (status IS NULL OR status <> 'cancelled')")->first();
        $todaysReservationsCount = (int)($cnt->cnt ?? 0);
        try {
            $pdo = $db->getConnection();
            $q = $pdo->prepare("SELECT id, name, group_name, people_count, slot_code, status FROM group_reservations WHERE reserved_date = CURDATE() AND (status IS NULL OR status <> 'cancelled') ORDER BY FIELD(status,'confirmed','pending','cancelled'), id DESC LIMIT 5");
            $q->execute();
            $todaysReservations = $q->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $ie) { $todaysReservations = []; }
    } catch (Throwable $e) {
        $todaysReservationsCount = 0; $todaysReservations = [];
    }
    
} catch (PDOException $e) {
    // Log error
    error_log("Dashboard error: " . $e->getMessage());
    $error = "데이터를 불러오는 중 오류가 발생했습니다.";
}
?>

<!-- Main Content -->
<div class="space-y-6">
    <!-- Stats Row (4 Cards) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- 1. Plants -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-leaf text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-gray-500 text-sm font-medium">식물 등록수</h3>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($totalPlants); ?></p>
                </div>
            </div>
            <div class="mt-4">
                <a href="/admin/index.php?page=plants/manage" class="text-sm text-indigo-600 hover:text-indigo-800">관리하기 <i class="fas fa-arrow-right ml-1 text-xs"></i></a>
            </div>
        </div>
        
        <!-- 2. Today Reservations -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-calendar-check text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-gray-500 text-sm font-medium">오늘 예약</h3>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($todaysReservationsCount); ?></p>
                </div>
            </div>
            <div class="mt-4">
                <a href="?page=reservation/list" class="text-sm text-indigo-600 hover:text-indigo-800">예약 관리 <i class="fas fa-arrow-right ml-1 text-xs"></i></a>
            </div>
        </div>
        
        <!-- 3. Active Popups -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-pink-100 text-pink-600">
                    <i class="fas fa-window-restore text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-gray-500 text-sm font-medium">활성 팝업</h3>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($popupsCount); ?></p>
                </div>
            </div>
            <div class="mt-4">
                <a href="?page=popups" class="text-sm text-indigo-600 hover:text-indigo-800">팝업 관리 <i class="fas fa-arrow-right ml-1 text-xs"></i></a>
            </div>
        </div>
        
        <!-- 4. Boards -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-cyan-100 text-cyan-600">
                    <i class="fas fa-clipboard-list text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-gray-500 text-sm font-medium">게시판 수</h3>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($boardsCount); ?></p>
                </div>
            </div>
            <div class="mt-4">
                <a href="?page=board/list" class="text-sm text-indigo-600 hover:text-indigo-800">게시판 관리 <i class="fas fa-arrow-right ml-1 text-xs"></i></a>
            </div>
        </div>
    </div>
    
    <!-- Details Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Left: Today's Posts (Recent Activities) -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-lg font-medium text-gray-900">오늘 등록된 게시글</h3>
                <span class="text-xs text-gray-500"><?php echo date('Y-m-d'); ?></span>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    <?php if (!empty($recentActivities)): ?>
                        <?php foreach ($recentActivities as $activity): ?>
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <div class="flex items-center justify-center w-8 h-8 rounded-full bg-indigo-50 text-indigo-600">
                                        <i class="fas fa-pencil-alt text-xs"></i>
                                    </div>
                                </div>
                                <div class="ml-3 w-full">
                                    <p class="text-sm text-gray-800 font-medium truncate"><?php echo htmlspecialchars($activity['description']); ?></p>
                                    <div class="flex justify-between items-center mt-1">
                                        <span class="text-xs text-gray-500"><?php echo htmlspecialchars($activity['username'] ?? '익명'); ?></span>
                                        <span class="text-xs text-gray-400"><?php echo date('H:i', strtotime($activity['created_at'])); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-sm text-gray-500 py-4 text-center">오늘 등록된 게시글이 없습니다.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Right: Today's Reservations List -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-lg font-medium text-gray-900">오늘 예약 현황</h3>
                <a href="?page=reservation/list" class="text-xs text-indigo-600 hover:underline">전체보기</a>
            </div>
            <div class="divide-y">
                <?php if (!empty($todaysReservations)): ?>
                    <?php foreach ($todaysReservations as $rv): ?>
                        <div class="p-4 hover:bg-gray-50 flex items-center justify-between">
                            <div class="truncate pr-4">
                                <div class="font-medium text-gray-800 truncate"><?php echo htmlspecialchars($rv['group_name'] ?: ($rv['name'] ?? '')); ?></div>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 mr-1"><?php echo htmlspecialchars($rv['slot_code'] ?? ''); ?>회차</span>
                                    인원: <?php echo (int)$rv['people_count']; ?>명
                                </div>
                            </div>
                            <div>
                                <?php 
                                  $stColor = 'bg-gray-100 text-gray-600';
                                  if(($rv['status']??'')==='confirmed') $stColor='bg-green-100 text-green-700';
                                  elseif(($rv['status']??'')==='cancelled') $stColor='bg-red-100 text-red-700';
                                  elseif(($rv['status']??'')==='pending') $stColor='bg-yellow-100 text-yellow-700';
                                ?>
                                <span class="px-2 py-1 text-xs rounded-full <?php echo $stColor; ?>"><?php echo htmlspecialchars($rv['status'] ?? '-'); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="p-8 text-center text-sm text-gray-500">오늘 예약된 건이 없습니다.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
