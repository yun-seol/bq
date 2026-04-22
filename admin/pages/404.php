<?php
/**
 * Admin 404 Page
 */

$pageTitle = '404 - 페이지를 찾을 수 없습니다';

include __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-2xl mx-auto">
  <div class="bg-white shadow rounded-lg p-8 text-center">
    <div class="text-6xl font-bold text-indigo-600 mb-4">404</div>
    <h2 class="text-2xl font-semibold text-gray-900 mb-2">페이지를 찾을 수 없습니다</h2>
    <p class="text-gray-600 mb-6">요청하신 페이지가 존재하지 않거나 이동되었을 수 있습니다.</p>
    <div class="flex justify-center space-x-3">
      <a href="<?php echo BASE_URL; ?>" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">대시보드로 이동</a>
      <a href="<?php echo BASE_URL; ?>?page=menu/manage" class="px-4 py-2 bg-gray-100 text-gray-800 rounded-md hover:bg-gray-200">메뉴 관리</a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
