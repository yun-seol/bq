<?php
/**
 * Menu Management - List
 */

$pageTitle = '메뉴 관리';
$pageSubtitle = '메뉴 목록';

// Include header
include __DIR__ . '/../../includes/header.php';
?>

<div class="bg-white shadow rounded-lg p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
        <a href="?page=menu/write" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
            <i class="fas fa-plus mr-2"></i> 새 메뉴 추가
        </a>
    </div>

    <!-- Search and Filter -->
    <div class="mb-6">
        <div class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <div class="relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                    <input type="text" id="searchInput" class="focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 pr-12 sm:text-sm border-gray-300 rounded-md h-10" placeholder="검색어를 입력하세요">
                </div>
            </div>
            <div class="w-full sm:w-48">
                <select id="statusFilter" class="block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md h-10">
                    <option value="">전체 상태</option>
                    <option value="active">활성</option>
                    <option value="inactive">비활성</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Menu List Table -->
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">메뉴명</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">URL</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">상위 메뉴</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">정렬</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">상태</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">관리</th>
                </tr>
            </thead>
            <tbody id="menuList" class="bg-white divide-y divide-gray-200">
                <!-- Data will be loaded via AJAX -->
                <tr>
                    <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">
                        <div class="animate-pulse py-8">
                            <div class="h-4 bg-gray-200 rounded w-1/4 mx-auto"></div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4 flex items-center justify-between" id="pagination">
        <!-- Pagination will be loaded via AJAX -->
    </div>
</div>

<script>
$(document).ready(function() {
    // Load menu list
    loadMenuList();

    // Search and filter handlers
    $('#searchInput, #statusFilter').on('keyup change', function() {
        loadMenuList();
    });

    // Delete menu handler
    $(document).on('click', '.delete-menu', function(e) {
        e.preventDefault();
        const menuId = $(this).data('id');
        
        if (confirm('정말로 이 메뉴를 삭제하시겠습니까?\n하위 메뉴도 함께 삭제됩니다.')) {
            $.ajax({
                url: '/admin/api/menu/delete.php',
                type: 'POST',
                data: { id: menuId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('메뉴가 삭제되었습니다.');
                        loadMenuList();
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

    // Toggle status handler
    $(document).on('change', '.toggle-status', function() {
        const menuId = $(this).data('id');
        const isActive = $(this).is(':checked') ? 1 : 0;
        
        $.ajax({
            url: '/admin/api/menu/update_status.php',
            type: 'POST',
            data: { 
                id: menuId,
                status: isActive
            },
            dataType: 'json',
            success: function(response) {
                if (!response.success) {
                    alert('상태 변경 중 오류가 발생했습니다: ' + (response.message || '알 수 없는 오류'));
                    // Revert the toggle if there was an error
                    $('.toggle-status[data-id="' + menuId + '"]').prop('checked', !isActive);
                }
            },
            error: function() {
                alert('서버와의 통신 중 오류가 발생했습니다.');
                // Revert the toggle if there was an error
                $('.toggle-status[data-id="' + menuId + '"]').prop('checked', !isActive);
            }
        });
    });
});

function loadMenuList(page = 1) {
    const search = $('#searchInput').val();
    const status = $('#statusFilter').val();
    
    $.ajax({
        url: '/admin/api/menu/list.php',
        type: 'GET',
        data: { 
            page: page,
            search: search,
            status: status
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                renderMenuList(response.data);
                renderPagination(response.pagination);
            } else {
                $('#menuList').html('<tr><td colspan="7" class="px-6 py-4 text-center text-sm text-red-500">' + (response.message || '데이터를 불러오는 중 오류가 발생했습니다.') + '</td></tr>');
            }
        },
        error: function() {
            $('#menuList').html('<tr><td colspan="7" class="px-6 py-4 text-center text-sm text-red-500">서버와의 통신 중 오류가 발생했습니다.</td></tr>');
        }
    });
}

function renderMenuList(menus) {
    if (menus.length === 0) {
        $('#menuList').html('<tr><td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">등록된 메뉴가 없습니다.</td></tr>');
        return;
    }

    let html = '';
    menus.forEach(function(menu) {
        html += `
        <tr class="hover:bg-gray-50">
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${menu.id}</td>
            <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center">
                    <div class="ml-4">
                        <div class="text-sm font-medium text-gray-900">${menu.name}</div>
                    </div>
                </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${menu.url || '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${menu.parent_name || '최상위'}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${menu.sort_order}</td>
            <td class="px-6 py-4 whitespace-nowrap">
                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${menu.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">
                    ${menu.status === 'active' ? '활성' : '비활성'}
                </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                <a href="?page=menu/builder&builder=grapes" class="text-indigo-600 hover:text-indigo-900 mr-4">페이지 빌더</a>
                <a href="?page=menu/edit&id=${menu.id}" class="text-gray-600 hover:text-gray-900 mr-4">속성수정</a>
                <a href="#" class="text-red-600 hover:text-red-900 delete-menu" data-id="${menu.id}">삭제</a>
            </td>
        </tr>`;
    });
    
    $('#menuList').html(html);
}

function renderPagination(pagination) {
    if (!pagination || pagination.total_pages <= 1) {
        $('#pagination').html('');
        return;
    }

    let html = `
    <div class="flex-1 flex items-center justify-between">
        <div>
            <p class="text-sm text-gray-700">
                총 <span class="font-medium">${pagination.total_items}</span>개 중
                <span class="font-medium">${pagination.start_item}</span>-<span class="font-medium">${pagination.end_item}</span>번째
            </p>
        </div>
        <div class="flex items-center space-x-2">
            <button onclick="loadMenuList(${pagination.current_page - 1})" ${pagination.current_page <= 1 ? 'disabled' : ''} class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md ${pagination.current_page <= 1 ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700 hover:bg-gray-50'}">
                이전
            </button>
            <div class="flex space-x-1">
                ${Array.from({length: pagination.total_pages}, (_, i) => i + 1).map(page => `
                    <button onclick="loadMenuList(${page})" class="relative inline-flex items-center px-4 py-2 border ${pagination.current_page === page ? 'bg-indigo-50 border-indigo-500 text-indigo-600' : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50'} text-sm font-medium">
                        ${page}
                    </button>
                `).join('')}
            </div>
            <button onclick="loadMenuList(${pagination.current_page + 1})" ${pagination.current_page >= pagination.total_pages ? 'disabled' : ''} class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md ${pagination.current_page >= pagination.total_pages ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700 hover:bg-gray-50'}">
                다음
            </button>
        </div>
    </div>`;

    $('#pagination').html(html);
}
</script>

<?php
// Include footer
include __DIR__ . '/../../includes/footer.php';
?>
