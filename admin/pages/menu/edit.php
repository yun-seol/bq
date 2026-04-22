<?php
/**
 * Menu Management - Edit
 */

$pageTitle = '메뉴 관리';
$pageSubtitle = '메뉴 수정';

// Include header
include __DIR__ . '/../../includes/header.php';

// Get menu ID from URL
$menuId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$menuId) {
    header('Location: ?page=menu/list');
    exit;
}

// Get menu data
try {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM menus WHERE id = ?");
    $stmt->execute([$menuId]);
    $menu = $stmt->fetch(PDO::FETCH_OBJ);
    
    if (!$menu) {
        header('Location: ?page=menu/list&error=not_found');
        exit;
    }
    
    // Get parent menus for dropdown (exclude current menu and its children)
    $stmt = $db->query("SELECT id, name, parent_id, level FROM menus WHERE status = 'active' AND id != $menuId AND (parent_id != $menuId OR parent_id IS NULL) ORDER BY parent_id, sort_order");
    $parentMenus = $stmt->fetchAll(PDO::FETCH_OBJ);
    
} catch (Exception $e) {
    error_log("Error fetching menu data: " . $e->getMessage());
    header('Location: ?page=menu/list&error=db_error');
    exit;
}
?>

<div class="bg-white shadow rounded-lg p-6">
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
        <p class="mt-1 text-sm text-gray-500">메뉴 정보를 수정합니다.</p>
    </div>

    <form id="menuForm" class="space-y-6">
        <input type="hidden" name="id" value="<?php echo $menu->id; ?>">
        
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <!-- Menu Name -->
            <div class="sm:col-span-2">
                <label for="name" class="block text-sm font-medium text-gray-700">메뉴명 <span class="text-red-500">*</span></label>
                <div class="mt-1">
                    <input type="text" name="name" id="name" required
                        value="<?php echo htmlspecialchars($menu->name); ?>"
                        class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">
                </div>
            </div>

            <!-- Menu URL -->
            <div class="sm:col-span-2">
                <label for="url" class="block text-sm font-medium text-gray-700">URL</label>
                <div class="mt-1">
                    <input type="text" name="url" id="url"
                        value="<?php echo htmlspecialchars($menu->url); ?>"
                        class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md"
                        placeholder="/example/page">
                </div>
            </div>

            <!-- Parent Menu -->
            <div>
                <label for="parent_id" class="block text-sm font-medium text-gray-700">상위 메뉴</label>
                <select id="parent_id" name="parent_id"
                    class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                    <option value="0">최상위 메뉴</option>
                    <?php foreach ($parentMenus as $parent): ?>
                        <option value="<?php echo $parent->id; ?>" <?php echo $menu->parent_id == $parent->id ? 'selected' : ''; ?>>
                            <?php echo str_repeat('&nbsp;&nbsp;', $parent->level * 2) . htmlspecialchars($parent->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Sort Order -->
            <div>
                <label for="sort_order" class="block text-sm font-medium text-gray-700">정렬 순서</label>
                <input type="number" name="sort_order" id="sort_order" 
                    value="<?php echo $menu->sort_order; ?>" min="0"
                    class="mt-1 block w-full sm:text-sm border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <!-- Status -->
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">상태</label>
                <select id="status" name="status"
                    class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                    <option value="active" <?php echo $menu->status === 'active' ? 'selected' : ''; ?>>활성</option>
                    <option value="inactive" <?php echo $menu->status === 'inactive' ? 'selected' : ''; ?>>비활성</option>
                </select>
            </div>

            <!-- Icon -->
            <div>
                <label for="icon" class="block text-sm font-medium text-gray-700">아이콘</label>
                <div class="mt-1 relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-icons text-gray-400"></i>
                    </div>
                    <input type="text" name="icon" id="icon"
                        value="<?php echo htmlspecialchars($menu->icon); ?>"
                        class="focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 sm:text-sm border-gray-300 rounded-md"
                        placeholder="fas fa-home">
                </div>
            </div>
        </div>

        <!-- Permissions -->
        <div class="pt-4 border-t border-gray-200">
            <h3 class="text-lg font-medium text-gray-900 mb-4">접근 권한</h3>
            <div class="space-y-3">
                <div class="flex items-center">
                    <input id="is_admin" name="is_admin" type="checkbox" 
                        <?php echo $menu->is_admin ? 'checked' : ''; ?>
                        class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                    <label for="is_admin" class="ml-2 block text-sm text-gray-700">관리자 전용 메뉴</label>
                </div>
                <div class="flex items-center">
                    <input id="is_login_required" name="is_login_required" type="checkbox"
                        <?php echo $menu->is_login_required ? 'checked' : ''; ?>
                        class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                    <label for="is_login_required" class="ml-2 block text-sm text-gray-700">로그인 필요</label>
                </div>
            </div>
        </div>

        <!-- Buttons -->
        <div class="pt-5">
            <div class="flex justify-between">
                <div>
                    <button type="button" id="deleteBtn" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                        삭제
                    </button>
                </div>
                <div class="flex space-x-3">
                    <a href="?page=menu/list" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        취소
                    </a>
                    <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        저장
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
$(document).ready(function() {
    // Form submission
    $('#menuForm').on('submit', function(e) {
        e.preventDefault();
        
        // Get form data
        const formData = {
            id: $('input[name="id"]').val(),
            name: $('#name').val(),
            url: $('#url').val(),
            parent_id: $('#parent_id').val(),
            sort_order: $('#sort_order').val(),
            status: $('#status').val(),
            icon: $('#icon').val(),
            is_admin: $('#is_admin').is(':checked') ? 1 : 0,
            is_login_required: $('#is_login_required').is(':checked') ? 1 : 0
        };

        // Validate form
        if (!formData.name) {
            alert('메뉴명을 입력해주세요.');
            $('#name').focus();
            return false;
        }

        // Show loading
        const $submitBtn = $(this).find('button[type="submit"]');
        const originalBtnText = $submitBtn.html();
        $submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> 처리 중...');

        // Submit form via AJAX
        $.ajax({
            url: '/admin/api/menu/update.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('메뉴가 성공적으로 수정되었습니다.');
                    window.location.href = '?page=menu/list';
                } else {
                    alert('오류가 발생했습니다: ' + (response.message || '알 수 없는 오류'));
                    $submitBtn.prop('disabled', false).html(originalBtnText);
                }
            },
            error: function(xhr, status, error) {
                let errorMessage = '서버와의 통신 중 오류가 발생했습니다.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                alert(errorMessage);
                $submitBtn.prop('disabled', false).html(originalBtnText);
            }
        });
    });

    // Delete button handler
    $('#deleteBtn').on('click', function() {
        if (confirm('정말로 이 메뉴를 삭제하시겠습니까?\n하위 메뉴도 함께 삭제됩니다.')) {
            const menuId = $('input[name="id"]').val();
            
            $.ajax({
                url: '/admin/api/menu/delete.php',
                type: 'POST',
                data: { id: menuId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('메뉴가 삭제되었습니다.');
                        window.location.href = '?page=menu/list';
                    } else {
                        alert('삭제 중 오류가 발생했습니다: ' + (response.message || '알 수 없는 오류'));
                    }
                },
                error: function() {
                    alert('서버와의 통신 중 오류가 발생했습니다.');
                }
            });
        }
    });
});
</script>

<?php
// Include footer
include __DIR__ . '/../../includes/footer.php';
?>
