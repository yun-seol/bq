<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>식물원 관리자 - <?php echo isset($pageTitle) ? $pageTitle : '대시보드'; ?></title>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="/assets/images/favicons/favicon.ico" type="image/x-icon">
    
    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- jQuery (load early so page scripts can use $) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Select2 (Enhanced Select boxes) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <!-- Admin Global Styles -->
    <link rel="stylesheet" href="/admin/asset/css/admin.css">
    
    <!-- Custom CSS -->
    <style>
        body {
            font-family: 'Noto Sans KR', sans-serif;
        }
        .sidebar {
            transition: all 0.3s;
            z-index: 40;
        }
        .sidebar.collapsed {
            margin-left: -250px;
        }
        .main-content {
            transition: all 0.3s;
        }
        .main-content.expanded {
            margin-left: 0;
            width: 100%;
        }
        .dropdown:hover .dropdown-menu {
            display: block;
        }
        .dropdown-menu {
            display: none;
        }
        .dropdown-menu.show {
            display: block;
        }
        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1a202c;
        }
        .breadcrumb {
            font-size: 0.875rem;
            color: #718096;
        }
        .breadcrumb a {
            color: #4a5568;
            text-decoration: none;
        }
        .breadcrumb a:hover {
            color: #2d3748;
            text-decoration: underline;
        }
        /* Ensure main content fills the available space */
        #mainContent {
            width: 100%;
            min-height: 100vh;
            background-color: #ffffff;
        }
        /* Remove constrained widths inside content */
        #mainContent .max-w-7xl,
        #mainContent .max-w-6xl,
        #mainContent .max-w-5xl,
        #mainContent .max-w-4xl,
        #mainContent .max-w-3xl,
        #mainContent .max-w-2xl,
        #mainContent .max-w-xl,
        #mainContent .max-w-lg,
        #mainContent .container {
            max-width: 100% !important;
            width: 100% !important;
        }
        /* Remove auto-centering margins */
        #mainContent .mx-auto,
        #mainContent .container {
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        /* Remove outer padding on top-level sections if present */
        #mainContent > main > div:first-child {
            margin: 0;
        }
    </style>
</head>
<body class="bg-gray-100">
    <script>
    // Global toast utility for admin (idempotent)
    (function(){
      if (!window.showToast){
        window.showToast = function(message, type){
          var wrap = document.getElementById('toastWrap');
          if (!wrap){
            wrap = document.createElement('div');
            wrap.id = 'toastWrap';
            wrap.className = 'fixed top-4 right-4 z-50 space-y-2';
            document.body.appendChild(wrap);
          }
          var el = document.createElement('div');
          var clsMap = { info:'bg-gray-800 text-white', success:'bg-green-600 text-white', warn:'bg-yellow-600 text-white', error:'bg-red-600 text-white' };
          el.className = 'px-4 py-2 rounded shadow ' + (clsMap[type]||clsMap.info);
          el.textContent = message;
          wrap.appendChild(el);
          setTimeout(function(){ el.style.opacity='0'; el.style.transition='opacity .3s'; setTimeout(function(){ el.remove(); }, 300); }, 2500);
        };
      }
    })();
    </script>
    <script>
    // Select2 전역 초기화 (관리자 공통)
    document.addEventListener('DOMContentLoaded', function(){
        try {
            if (window.jQuery && typeof jQuery.fn.select2 === 'function') {
                const $ = window.jQuery;
                // 1) 명시적 대상: .select2 또는 [data-select2]
                $('.select2, [data-select2]').select2({ width: '100%' });
                // 2) 기본 대상: 메인 콘텐츠 내 일반 select (opt-out: [data-no-select2])
                $('#mainContent select').not('[data-no-select2]').not('.select2').not('[data-select2]').each(function(){
                    try { $(this).select2({ width: '100%' }); } catch(e) {}
                });
            }
        } catch(e) { /* ignore */ }
    });
    </script>
    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white p-6 rounded-lg shadow-lg">
            <div class="flex items-center">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600 mr-3"></div>
                <span class="text-gray-700">처리 중입니다...</span>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="fixed top-4 right-4 z-50 hidden">
        <div class="bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <span id="toast-message">성공적으로 저장되었습니다.</span>
        </div>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="fixed top-4 right-4 z-50">
            <div class="bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                <span><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="fixed top-4 right-4 z-50">
            <div class="bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <span><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Container -->
    <div class="flex min-h-screen bg-gray-100">
        <!-- Include Sidebar -->
        <?php 
        if (!isset($currentPage)) {
            $currentPage = $_GET['page'] ?? 'dashboard';
        }
        include __DIR__ . '/sidebar.php'; 
        ?>
        
        <!-- Main Content -->
        <div id="mainContent" class="main-content flex-1 flex flex-col w-full min-h-screen <?php echo (isset($auth) && $auth->isLoggedIn()) ? 'ml-64' : ''; ?>">
            <main class="flex-1 overflow-y-auto w-full h-full p-0">
