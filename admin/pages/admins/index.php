<?php
/**
 * Botanical Garden Admin - Manage Administrators
 */

$pageTitle = '관리자 관리';

// Check permissions
if (!$auth->hasPermission('manage_admins')) {
    $_SESSION['error_message'] = '관리자 관리 권한이 없습니다.';
    header('Location: index.php?page=dashboard');
    exit;
}

// 공통 관리자 레이아웃 적용
include __DIR__ . '/../../includes/header.php';

try {
    $db = Database::getInstance();
    // 이름 컬럼 동적 감지 (full_name / name / username)
    $nameExpr = 'a.username';
    try {
        $colFull = $db->query("SHOW COLUMNS FROM `".DB_PREFIX."admins` LIKE 'full_name'")->first();
        $colName = $db->query("SHOW COLUMNS FROM `".DB_PREFIX."admins` LIKE 'name'")->first();
        if ($colFull && $colName) { $nameExpr = 'COALESCE(a.full_name, a.name)'; }
        else if ($colFull) { $nameExpr = 'a.full_name'; }
        else if ($colName) { $nameExpr = 'a.name'; }
    } catch (Throwable $e) { /* keep default */ }
    
    // Handle search and filters
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
    $page = isset($_GET['page_num']) ? max(1, (int)$_GET['page_num']) : 1;
    $perPage = 10;
    $offset = ($page - 1) * $perPage;
    
    // Build query
    $whereClause = '1=1';
    $params = [];
    
    if (!empty($search)) {
        $whereClause .= " AND (a.username LIKE ? OR a.email LIKE ? OR {$nameExpr} LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    if (!empty($statusFilter) && in_array($statusFilter, ['active', 'inactive', 'suspended'])) {
        $whereClause .= ' AND a.status = ?';
        $params[] = $statusFilter;
    }
    
    // Get total count for pagination
    $totalAdmins = $db->query("SELECT COUNT(*) as count FROM " . DB_PREFIX . "admins a WHERE $whereClause", $params)->first()->count;
    $totalPages = ceil($totalAdmins / $perPage);
    
    // Get admins with pagination
    $query = "SELECT a.*, 
                     {$nameExpr} AS display_name,
                     (SELECT COUNT(*) FROM " . DB_PREFIX . "admin_permissions ap WHERE ap.admin_id = a.id) as permission_count
              FROM " . DB_PREFIX . "admins a 
              WHERE $whereClause 
              ORDER BY a.created_at DESC 
              LIMIT $offset, $perPage";
    
    $admins = $db->query($query, $params)->results();
    
    // Handle admin status toggle
    if (isset($_GET['toggle_status']) && is_numeric($_GET['toggle_status'])) {
        $adminId = (int)$_GET['toggle_status'];
        
        // Prevent deactivating self
        if ($adminId !== $auth->user()->id) {
            $admin = $db->query("SELECT id, status FROM " . DB_PREFIX . "admins WHERE id = ?", [$adminId])->first();
            if ($admin) {
                $newStatus = $admin->status === 'active' ? 'inactive' : 'active';
                $db->query("UPDATE " . DB_PREFIX . "admins SET status = ? WHERE id = ?", [$newStatus, $adminId]);
                
                // Log activity
                $db->query("INSERT INTO " . DB_PREFIX . "activity_log (admin_id, action, details) VALUES (?, ?, ?)", 
                    [$auth->user()->id, 'admin_status_change', "Changed status of admin #$adminId to $newStatus"]);
                
                $_SESSION['success_message'] = '관리자 상태가 업데이트되었습니다.';
                
                // Redirect to remove the toggle_status parameter
                $queryParams = $_GET;
                unset($queryParams['toggle_status']);
                $queryString = http_build_query($queryParams);
                header("Location: index.php?$queryString");
                exit;
            }
        } else {
            $_SESSION['error_message'] = '자신의 계정 상태는 변경할 수 없습니다.';
            
            // Redirect to remove the toggle_status parameter
            $queryParams = $_GET;
            unset($queryParams['toggle_status']);
            $queryString = http_build_query($queryParams);
            header("Location: index.php?$queryString");
            exit;
        }
    }
    
    // Handle admin deletion
    if (isset($_POST['delete_admin']) && is_numeric($_POST['admin_id'])) {
        $adminId = (int)$_POST['admin_id'];
        
        // Prevent deleting self
        if ($adminId !== $auth->user()->id) {
            try {
                // Start transaction
                $db->beginTransaction();
                
                // Delete admin permissions
                $db->query("DELETE FROM " . DB_PREFIX . "admin_permissions WHERE admin_id = ?", [$adminId]);
                
                // Delete admin
                $db->query("DELETE FROM " . DB_PREFIX . "admins WHERE id = ?", [$adminId]);
                
                // Log activity
                $db->query("INSERT INTO " . DB_PREFIX . "activity_log (admin_id, action, details) VALUES (?, ?, ?)", 
                    [$auth->user()->id, 'admin_deleted', "Deleted admin #$adminId"]);
                
                $db->commit();
                
                $_SESSION['success_message'] = '관리자가 성공적으로 삭제되었습니다.';
                
                // Redirect to remove any parameters
                $queryParams = $_GET;
                unset($queryParams['delete']);
                $queryString = http_build_query($queryParams);
                header("Location: index.php?$queryString");
                exit;
                
            } catch (Exception $e) {
                $db->rollBack();
                $_SESSION['error_message'] = '관리자 삭제 중 오류가 발생했습니다: ' . $e->getMessage();
            }
        } else {
            $_SESSION['error_message'] = '자신의 계정은 삭제할 수 없습니다.';
            
            // Redirect to remove any parameters
            $queryParams = $_GET;
            unset($queryParams['delete']);
            $queryString = http_build_query($queryParams);
            header("Location: index.php?$queryString");
            exit;
        }
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = '데이터를 불러오는 중 오류가 발생했습니다: ' . $e->getMessage();
    $admins = [];
    $totalAdmins = 0;
    $totalPages = 1;
}
?>

<!-- Page Header -->
<div class="md:flex md:items-center md:justify-between mb-6">
    <div class="flex-1 min-w-0">
        <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
            관리자 관리
        </h2>
        <p class="mt-1 text-sm text-gray-500">
            시스템 관리자 계정을 관리합니다. 관리자 추가, 수정, 삭제 및 권한 관리를 수행할 수 있습니다.
        </p>
    </div>
    <div class="mt-4 flex md:mt-0 md:ml-4">
        <a href="index.php?page=admins/create" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
            <i class="fas fa-plus mr-2"></i> 관리자 추가
        </a>
    </div>
</div>

<!-- Search and Filter -->
<div class="bg-white shadow sm:rounded-lg mb-6">
    <div class="px-4 py-5 sm:p-6">
        <form action="" method="get" class="space-y-4">
            <input type="hidden" name="page" value="admins">
            
            <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                <div class="sm:col-span-4">
                    <label for="search" class="block text-sm font-medium text-gray-700">검색</label>
                    <div class="mt-1 relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search); ?>" 
                               class="focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 pr-12 sm:text-sm border-gray-300 rounded-md" 
                               placeholder="아이디, 이메일, 이름으로 검색">
                        <div class="absolute inset-y-0 right-0 flex items-center">
                            <button type="submit" class="px-4 h-full bg-indigo-50 text-indigo-700 rounded-r-md hover:bg-indigo-100 focus:outline-none focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500">
                                검색
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="sm:col-span-2">
                    <label for="status" class="block text-sm font-medium text-gray-700">상태</label>
                    <select id="status" name="status" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                        <option value="">모든 상태</option>
                        <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>활성</option>
                        <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>비활성</option>
                        <option value="suspended" <?php echo $statusFilter === 'suspended' ? 'selected' : ''; ?>>정지됨</option>
                    </select>
                </div>
            </div>
            
            <?php if (!empty($search) || !empty($statusFilter)): ?>
                <div class="pt-2">
                    <a href="index.php?page=admins" class="text-sm text-indigo-600 hover:text-indigo-500">
                        <i class="fas fa-times mr-1"></i> 필터 초기화
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Admins Table -->
<div class="bg-white shadow overflow-hidden sm:rounded-lg">
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-green-700">
                        <?php 
                        echo htmlspecialchars($_SESSION['success_message']);
                        unset($_SESSION['success_message']);
                        ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700">
                        <?php 
                        echo htmlspecialchars($_SESSION['error_message']);
                        unset($_SESSION['error_message']);
                        ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="overflow-x-auto">
        <div class="align-middle inline-block min-w-full">
            <div class="overflow-hidden border-b border-gray-200">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">이름</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">아이디</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">이메일</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">권한 수</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">상태</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">마지막 로그인</th>
                            <th scope="col" class="relative px-6 py-3">
                                <span class="sr-only">관리</span>
                            </th>
                        </tr>
                    </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (count($admins) > 0): ?>
                    <?php foreach ($admins as $admin): 
                        $isCurrentUser = $admin->id === $auth->user()->id;
                    ?>
                    <tr class="hover:bg-gray-50">
                        <!-- Name -->
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold">
                                    <?php $__dn = $admin->display_name ?? ($admin->name ?? ($admin->full_name ?? 'A')); echo strtoupper(substr($__dn !== '' ? $__dn : 'A', 0, 1)); ?>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($admin->display_name ?? ($admin->name ?? ($admin->full_name ?? '이름 없음'))); ?>
                                        <?php if ($isCurrentUser): ?>
                                            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-100 text-indigo-800">
                                                나
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        <?php echo $admin->role ? htmlspecialchars(ucfirst($admin->role)) : '관리자'; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        
                        <!-- Username -->
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                            <?php echo htmlspecialchars($admin->username); ?>
                        </td>
                        
                        <!-- Email -->
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php echo htmlspecialchars($admin->email); ?>
                        </td>
                        
                        <!-- Permission Count -->
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                <?php echo $admin->permission_count ?? 0; ?>개 권한
                            </span>
                        </td>
                        
                        <!-- Status -->
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($admin->status === 'active'): ?>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle mr-1"></i> 활성
                                </span>
                            <?php elseif ($admin->status === 'inactive'): ?>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                    <i class="fas fa-pause-circle mr-1"></i> 비활성
                                </span>
                            <?php else: ?>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    <i class="fas fa-ban mr-1"></i> 정지됨
                                </span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- Last Login -->
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php if ($admin->last_login): ?>
                                <span title="<?php echo date('Y-m-d H:i:s', strtotime($admin->last_login)); ?>">
                                    <?php 
                                    $lastLogin = new DateTime($admin->last_login);
                                    $now = new DateTime();
                                    $interval = $lastLogin->diff($now);
                                    
                                    if ($interval->y > 0) {
                                        echo $interval->y . '년 전';
                                    } elseif ($interval->m > 0) {
                                        echo $interval->m . '개월 전';
                                    } elseif ($interval->d > 0) {
                                        echo $interval->d . '일 전';
                                    } elseif ($interval->h > 0) {
                                        echo $interval->h . '시간 전';
                                    } elseif ($interval->i > 0) {
                                        echo $interval->i . '분 전';
                                    } else {
                                        echo '방금 전';
                                    }
                                    ?>
                                </span>
                            <?php else: ?>
                                <span class="text-gray-400">로그인 기록 없음</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- Actions -->
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex justify-end space-x-2">
                                <a href="index.php?page=admins/view&id=<?php echo $admin->id; ?>" 
                                   class="text-indigo-600 hover:text-indigo-900"
                                   title="상세 보기">
                                    <i class="fas fa-eye"></i>
                                    <span class="sr-only">상세 보기</span>
                                </a>
                                
                                <a href="index.php?page=admins/edit&id=<?php echo $admin->id; ?>" 
                                   class="text-indigo-600 hover:text-indigo-900"
                                   title="수정">
                                    <i class="fas fa-edit"></i>
                                    <span class="sr-only">수정</span>
                                </a>
                                
                                <?php if (!$isCurrentUser): ?>
                                    <button type="button" 
                                            onclick="toggleStatus(<?php echo $admin->id; ?>)"
                                            class="text-yellow-600 hover:text-yellow-900"
                                            title="<?php echo $admin->status === 'active' ? '비활성화' : '활성화'; ?>">
                                        <i class="fas fa-<?php echo $admin->status === 'active' ? 'pause' : 'play'; ?>" id="status-icon-<?php echo $admin->id; ?>"></i>
                                        <span class="sr-only"><?php echo $admin->status === 'active' ? '비활성화' : '활성화'; ?></span>
                                    </button>
                                    
                                    <button type="button" 
                                            onclick="confirmDelete(<?php echo $admin->id; ?>)"
                                            class="text-red-600 hover:text-red-900"
                                            title="삭제">
                                        <i class="fas fa-trash"></i>
                                        <span class="sr-only">삭제</span>
                                    </button>
                                <?php else: ?>
                                    <span class="text-gray-300">
                                        <i class="fas fa-pause"></i>
                                    </span>
                                    <span class="text-gray-300">
                                        <i class="fas fa-trash"></i>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Delete Confirmation Modal -->
                    <div id="delete-modal-<?php echo $admin->id; ?>" class="hidden fixed z-10 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
                            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                                <div class="sm:flex sm:items-start">
                                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                                        <i class="fas fa-exclamation text-red-600"></i>
                                    </div>
                                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                        <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                            관리자 삭제
                                        </h3>
                                        <div class="mt-2">
                                            <p class="text-sm text-gray-500">
                                                정말로 이 관리자 계정을 삭제하시겠습니까? 이 작업은 되돌릴 수 없습니다.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                                    <form action="" method="post" class="inline-block">
                                        <input type="hidden" name="admin_id" value="<?php echo $admin->id; ?>">
                                        <button type="submit" name="delete_admin" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                                            삭제
                                        </button>
                                    </form>
                                    <button type="button" onclick="document.getElementById('delete-modal-<?php echo $admin->id; ?>').classList.add('hidden')" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:w-auto sm:text-sm">
                                        취소
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                        <div class="flex flex-col items-center justify-center py-6">
                            <i class="fas fa-users-slash text-4xl text-gray-300 mb-3"></i>
                            <p class="text-gray-500">등록된 관리자가 없습니다.</p>
                            <?php if (!empty($search) || !empty($statusFilter)): ?>
                                <p class="text-sm text-gray-400 mt-2">검색 조건을 변경해 보세요.</p>
                            <?php else: ?>
                                <a href="index.php?page=admins/create" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    <i class="fas fa-plus mr-2"></i> 관리자 추가하기
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
            <div class="flex-1 flex justify-between sm:hidden">
                <a href="?page=admins&page_num=<?php echo $page > 1 ? $page - 1 : 1; ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                    이전
                </a>
                            <a href="?page=admins&page_num=<?php echo $page < $totalPages ? $page + 1 : $totalPages; ?>" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                다음
                            </a>
                        </div>
                        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm text-gray-700">
                                    총 <span class="font-medium"><?php echo number_format($totalAdmins); ?></span>명 중
                                    <span class="font-medium"><?php echo number_format(($page - 1) * $perPage + 1); ?></span>-
                                    <span class="font-medium"><?php echo min($page * $perPage, $totalAdmins); ?></span>번째
                                </p>
                            </div>
                            <div>
                                <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                    <a href="?page=admins&page_num=<?php echo $page > 1 ? $page - 1 : 1; ?>" class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        <span class="sr-only">이전</span>
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                    
                                    <?php 
                                    $startPage = max(1, $page - 2);
                                    $endPage = min($startPage + 4, $totalPages);
                                    $startPage = max(1, min($startPage, $totalPages - 4));
                                    
                                    // First page
                                    if ($startPage > 1): ?>
                                        <a href="?page=admins&page_num=1" class="bg-white border-gray-300 text-gray-500 hover:bg-gray-50 relative inline-flex items-center px-4 py-2 border text-sm font-medium">
                                            1
                                        </a>
                                        <?php if ($startPage > 2): ?>
                                            <span class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700">
                                                ...
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                        <a href="?page=admins&page_num=<?php echo $i; ?>" class="<?php echo $i == $page ? 'bg-indigo-50 border-indigo-500 text-indigo-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'; ?> relative inline-flex items-center px-4 py-2 border text-sm font-medium">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>
                                    
                                    <?php // Last page
                                    if ($endPage < $totalPages): ?>
                                        <?php if ($endPage < $totalPages - 1): ?>
                                            <span class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700">
                                                ...
                                            </span>
                                        <?php endif; ?>
                                        <a href="?page=admins&page_num=<?php echo $totalPages; ?>" class="bg-white border-gray-300 text-gray-500 hover:bg-gray-50 relative inline-flex items-center px-4 py-2 border text-sm font-medium">
                                            <?php echo $totalPages; ?>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="?page=admins&page_num=<?php echo $page < $totalPages ? $page + 1 : $totalPages; ?>" class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        <span class="sr-only">다음</span>
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </nav>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Status Toggle Form -->
<form id="status-form" action="" method="get" class="hidden">
    <input type="hidden" name="page" value="admins">
    <input type="hidden" name="toggle_status" id="toggle-status-id" value="">
    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
    <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>">
    <input type="hidden" name="page_num" value="<?php echo $page; ?>">
</form>

<script>
// Toggle admin status
function toggleStatus(adminId) {
    document.getElementById('toggle-status-id').value = adminId;
    document.getElementById('status-form').submit();
}

// Show delete confirmation modal
function confirmDelete(adminId) {
    document.getElementById('delete-modal-' + adminId).classList.remove('hidden');
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('bg-gray-500')) {
        document.querySelectorAll('[id^="delete-modal-"]').forEach(modal => {
            modal.classList.add('hidden');
        });
    }
}

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        document.querySelectorAll('[id^="delete-modal-"]').forEach(modal => {
            modal.classList.add('hidden');
        });
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
