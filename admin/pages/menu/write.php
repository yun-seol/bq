<?php
/**
 * Menu Management - Write
 */

$pageTitle = '메뉴 관리';
$pageSubtitle = '새 메뉴 추가';

// Include header
include __DIR__ . '/../../includes/header.php';

// Get parent menus for dropdown
$parentMenus = [];
try {
    $db = Database::getInstance();
    $stmt = $db->query("SELECT id, name, parent_id, level FROM menus WHERE status = 'active' ORDER BY parent_id, sort_order");
    $parentMenus = $stmt->fetchAll(PDO::FETCH_OBJ);
} catch (Exception $e) {
    // Handle error
    error_log("Error fetching parent menus: " . $e->getMessage());
}
?>

<div class="bg-white shadow rounded-lg p-6">
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
        <p class="mt-1 text-sm text-gray-500">새로운 메뉴를 추가합니다.</p>
    </div>

    <form id="menuForm" class="space-y-6">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <!-- Menu Name -->
            <div class="sm:col-span-2">
                <label for="name" class="block text-sm font-medium text-gray-700">메뉴명 <span class="text-red-500">*</span></label>
                <div class="mt-1">
                    <input type="text" name="name" id="name" required
                        class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">
                </div>
                <p class="mt-1 text-sm text-gray-500">사이트에 표시될 메뉴 이름을 입력하세요.</p>
            </div>

            <!-- Menu URL -->
            <div class="sm:col-span-2">
                <label for="url" class="block text-sm font-medium text-gray-700">URL</label>
                <div class="mt-1">
                    <input type="text" name="url" id="url"
                        class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md"
                        placeholder="/example/page">
                </div>
                <p class="mt-1 text-sm text-gray-500">메뉴 클릭 시 이동할 URL을 입력하세요. (예: /about, /products)</p>
            </div>

            <!-- Parent Menu -->
            <div>
                <label for="parent_id" class="block text-sm font-medium text-gray-700">상위 메뉴</label>
                <select id="parent_id" name="parent_id"
                    class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                    <option value="0">최상위 메뉴</option>
                    <?php foreach ($parentMenus as $menu): ?>
                        <option value="<?php echo $menu->id; ?>">
                            <?php echo str_repeat('&nbsp;&nbsp;', $menu->level * 2) . $menu->name; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Sort Order -->
            <div>
                <label for="sort_order" class="block text-sm font-medium text-gray-700">정렬 순서</label>
                <input type="number" name="sort_order" id="sort_order" value="0" min="0"
                    class="mt-1 block w-full sm:text-sm border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <!-- Status -->
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">상태</label>
                <select id="status" name="status"
                    class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                    <option value="active" selected>활성</option>
                    <option value="inactive">비활성</option>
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
                        class="focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 sm:text-sm border-gray-300 rounded-md"
                        placeholder="fas fa-home">
                </div>
                <p class="mt-1 text-sm text-gray-500">Font Awesome 아이콘 클래스를 입력하세요.</p>
            </div>
        </div>

        <!-- Permissions -->
        <div class="pt-4 border-t border-gray-200">
            <h3 class="text-lg font-medium text-gray-900 mb-4">접근 권한</h3>
            <div class="space-y-3">
                <div class="flex items-center">
                    <input id="is_admin" name="is_admin" type="checkbox" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                    <label for="is_admin" class="ml-2 block text-sm text-gray-700">관리자 전용 메뉴</label>
                </div>
                <div class="flex items-center">
                    <input id="is_login_required" name="is_login_required" type="checkbox" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                    <label for="is_login_required" class="ml-2 block text-sm text-gray-700">로그인 필요</label>
                </div>
            </div>
        </div>

        <!-- Buttons -->
        <div class="pt-5">
            <div class="flex justify-end space-x-3">
                <a href="?page=menu/list" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    취소
                </a>
                <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    저장
                </button>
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
            url: '/admin/api/menu/write.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('메뉴가 성공적으로 등록되었습니다.');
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

    // Set default sort order
    function setDefaultSortOrder() {
        const parentId = $('#parent_id').val();
        
        // Get the highest sort_order for the selected parent
        $.ajax({
            url: '/admin/api/menu/get_max_sort_order.php',
            type: 'GET',
            data: { parent_id: parentId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#sort_order').val(response.max_sort_order + 1);
                }
            }
        });
    }

    // Set default sort order when parent changes
    $('#parent_id').on('change', setDefaultSortOrder);
    
    // Set initial sort order
    setDefaultSortOrder();
});
</script>

<?php
// Include footer
include __DIR__ . '/../../includes/footer.php';
?>
