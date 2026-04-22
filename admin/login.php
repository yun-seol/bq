<?php
/**
 * Botanical Garden Admin - Login
 */

// Start session
session_start();

// Check if already logged in (Auth uses $_SESSION['admin_user'])
if (!empty($_SESSION['admin_user'])) {
    header('Location: index.php');
    exit;
}

// Include configuration and database (admin-local)
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/Auth.php';

// Initialize database connection
try {
    $db = Database::getInstance();
    $auth = new Auth($db);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Define variables and initialize with empty values
$username = $password = '';
$username_err = $password_err = $login_err = '';

// Process form data when form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if username is empty
    if (empty(trim($_POST['username']))) {
        $username_err = '아이디를 입력해주세요.';
    } else {
        $username = trim($_POST['username']);
    }
    
    // Check if password is empty
    if (empty(trim($_POST['password']))) {
        $password_err = '비밀번호를 입력해주세요.';
    } else {
        $password = trim($_POST['password']);
    }
    
    // Validate credentials
    if (empty($username_err) && empty($password_err)) {
        // Attempt to login
        $login_ok = $auth->login($username, $password);
        
        if ($login_ok) {
            // Login success, redirect to dashboard
            $_SESSION["success_message"] = '로그인되었습니다.';
            header('Location: index.php');
            exit;
        } else {
            // Login failed, display error message
            $login_err = '아이디 또는 비밀번호가 올바르지 않습니다.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>관리자 로그인 - Botanical Garden</title>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="/assets/images/favicon.ico" type="image/x-icon">
    
    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- Google Fonts - Noto Sans KR -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Noto Sans KR', sans-serif;
            background-color: #f8fafc;
        }
        .login-box {
            max-width: 400px;
            width: 90%;
        }
        .logo {
            font-size: 2.5rem;
            font-weight: 700;
            color: #4f46e5;
            margin-bottom: 1.5rem;
        }
        .input-field {
            transition: all 0.3s;
        }
        .input-field:focus {
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
            border-color: #6366f1;
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center px-4 py-12">
        <div class="login-box bg-white p-8 rounded-lg shadow-xl">
            <div class="text-center">
                <div class="flex justify-center mb-6">
                    <i class="fas fa-leaf text-4xl text-green-600 mr-3"></i>
                    <h1 class="text-3xl font-bold text-gray-800">식물원 관리자</h1>
                </div>
                <h2 class="mt-2 text-xl font-medium text-gray-700">관리자 로그인</h2>
                <p class="mt-1 text-sm text-gray-500">계속하려면 로그인하세요</p>
            </div>
            
            <?php 
            // Display login error if any
            if (!empty($login_err)) {
                echo '<div class="mt-4 p-3 bg-red-50 text-red-700 rounded-md text-sm">';
                echo '<i class="fas fa-exclamation-circle mr-2"></i>' . htmlspecialchars($login_err);
                echo '</div>';
            }
            ?>
            
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post" class="mt-6 space-y-6">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700">아이디</label>
                    <div class="mt-1 relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-user text-gray-400"></i>
                        </div>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               value="<?php echo htmlspecialchars($username); ?>" 
                               class="input-field block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm <?php echo (!empty($username_err)) ? 'border-red-300' : ''; ?>"
                               placeholder="아이디를 입력하세요"
                               autocomplete="username"
                               autofocus>
                    </div>
                    <?php if (!empty($username_err)): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $username_err; ?></p>
                    <?php endif; ?>
                </div>
                
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">비밀번호</label>
                    <div class="mt-1 relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-gray-400"></i>
                        </div>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="input-field block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm <?php echo (!empty($password_err)) ? 'border-red-300' : ''; ?>"
                               placeholder="비밀번호를 입력하세요"
                               autocomplete="current-password">
                    </div>
                    <?php if (!empty($password_err)): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $password_err; ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input id="remember-me" name="remember-me" type="checkbox" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                        <label for="remember-me" class="ml-2 block text-sm text-gray-700">
                            로그인 상태 유지
                        </label>
                    </div>
                    
                    <div class="text-sm">
                        <a href="forgot-password.php" class="font-medium text-indigo-600 hover:text-indigo-500">
                            비밀번호 찾기
                        </a>
                    </div>
                </div>
                
                <div>
                    <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        로그인
                    </button>
                </div>
            </form>
            
            <div class="mt-6">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    
                </div>
                
                
            </div>
            
            <div class="mt-8 text-center text-xs text-gray-500">
                <p>© <?php echo date('Y'); ?> Botanical Garden. All rights reserved.</p>
                <p class="mt-1">v1.0.0</p>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script>
        // Simple client-side validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            form.addEventListener('submit', function(e) {
                let isValid = true;
                const username = document.getElementById('username');
                const password = document.getElementById('password');
                
                // Reset previous errors
                document.querySelectorAll('.text-red-600').forEach(el => el.textContent = '');
                document.querySelectorAll('.border-red-300').forEach(el => el.classList.remove('border-red-300'));
                
                // Validate username
                if (!username.value.trim()) {
                    const errorEl = document.createElement('p');
                    errorEl.className = 'mt-1 text-sm text-red-600';
                    errorEl.textContent = '아이디를 입력해주세요.';
                    username.classList.add('border-red-300');
                    username.parentNode.parentNode.appendChild(errorEl);
                    isValid = false;
                }
                
                // Validate password
                if (!password.value) {
                    const errorEl = document.createElement('p');
                    errorEl.className = 'mt-1 text-sm text-red-600';
                    errorEl.textContent = '비밀번호를 입력해주세요.';
                    password.classList.add('border-red-300');
                    password.parentNode.parentNode.appendChild(errorEl);
                    isValid = false;
                }
                
                if (!isValid) {
                    e.preventDefault();
                    
                    // Scroll to first error
                    const firstError = document.querySelector('.text-red-600');
                    if (firstError) {
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                } else {
                    // Show loading state
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> 로그인 중...';
                    }
                }
            });
            
            // Auto capitalize first letter of username
            const usernameInput = document.getElementById('username');
            if (usernameInput) {
                usernameInput.addEventListener('input', function() {
                    if (this.value.length === 1) {
                        this.value = this.value.charAt(0).toLowerCase() + this.value.slice(1);
                    }
                });
            }
        });
    </script>
</body>
</html>
