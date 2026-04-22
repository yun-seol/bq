<?php
$pageTitle = '관리자 수정';

// Check permissions
if (!$auth->hasPermission('manage_admins')) {
    header('Location: index.php?page=dashboard');
    exit;
}

$db = Database::getInstance();
$errors = [];

// role 컬럼 ENUM 허용값 조회 (있을 때만)
$roleOptions = ['admin','editor','super']; // 안전 기본값
try {
    $col = $db->query("SHOW COLUMNS FROM `".DB_PREFIX."admins` LIKE 'role'")->first();
    if ($col && isset($col->Type)) {
        if (preg_match("/enum\((.*)\)/i", $col->Type, $m)) {
            $vals = array_map(function($v){ return trim($v, "'\" "); }, explode(',', $m[1]));
            if ($vals) { $roleOptions = $vals; }
        }
    }
} catch (Throwable $e) { /* ignore */ }

// 공통 관리자 레이아웃 적용
include __DIR__ . '/../../includes/header.php';

// Get admin ID from URL
$adminId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch admin data
$admin = $db->query("SELECT * FROM " . DB_PREFIX . "admins WHERE id = ?", [$adminId])->first();

// Check if admin exists
if (!$admin) {
    header('Location: index.php?page=admins');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $defaultRole = in_array('admin',$roleOptions,true) ? 'admin' : ($roleOptions[0] ?? null);
    $role = $_POST['role'] ?? ($admin->role ?? $defaultRole);
    if (!in_array($role, $roleOptions, true)) { $role = $defaultRole; }
    
    // Validate full name
    if (empty($fullName)) {
        $errors[] = 'Full name is required';
    }
    
    // Validate username
    if (empty($username)) {
        $errors[] = 'Username is required';
    } else if ($username !== $admin->username) {
        // Check if new username already exists
        $existing = $db->query("SELECT id FROM " . DB_PREFIX . "admins WHERE username = ? AND id != ?", [$username, $adminId])->first();
        if ($existing) {
            $errors[] = 'Username already exists';
        }
    }
    
    // Validate email
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    } else if ($email !== $admin->email) {
        // Check if new email already exists
        $existing = $db->query("SELECT id FROM " . DB_PREFIX . "admins WHERE email = ? AND id != ?", [$email, $adminId])->first();
        if ($existing) {
            $errors[] = 'Email already exists';
        }
    }
    
    // Validate password if provided
    if (!empty($password)) {
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long';
        }
        
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match';
        }
    }
    
    // If no errors, update the admin
    if (empty($errors)) {
        // 실제 스키마의 이름 컬럼 확인: full_name 또는 name
        $nameColumn = null;
        try {
            $hasFull = $db->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='".DB_PREFIX."admins' AND COLUMN_NAME='full_name'")->first();
            if ($hasFull) { $nameColumn = 'full_name'; }
            else {
                $hasName = $db->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='".DB_PREFIX."admins' AND COLUMN_NAME='name'")->first();
                if ($hasName) { $nameColumn = 'name'; }
            }
        } catch (Throwable $e) { $nameColumn = null; }

        $params = [
            'username' => $username,
            'email' => $email,
            'status' => $status,
            'id' => $adminId
        ];
        if ($nameColumn) { $params['name_val'] = $fullName; }
        
        $sql = "UPDATE " . DB_PREFIX . "admins SET 
                username = :username, 
                email = :email, 
                status = :status";
        if ($nameColumn) { $sql .= ", $nameColumn = :name_val"; }
        // role 컬럼이 있으면 role도 업데이트
        try {
            $col = $db->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '".DB_PREFIX."admins' AND COLUMN_NAME='role'")->first();
            if ($col) { $sql .= ", role = :role"; $params['role'] = $role; }
        } catch (Throwable $e) { /* ignore */ }
        
        // Update password if provided
        if (!empty($password)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $sql .= ", password = :password";
            $params['password'] = $hashedPassword;
        }
        
        $sql .= " WHERE id = :id";
        
        $db->query($sql, $params);
        
        // Update permissions
        $db->query("DELETE FROM " . DB_PREFIX . "admin_permissions WHERE admin_id = ?", [$adminId]);
        
        if (isset($_POST['permissions']) && is_array($_POST['permissions'])) {
            $permissionStmt = $db->getConnection()->prepare(
                "INSERT INTO " . DB_PREFIX . "admin_permissions (admin_id, permission_id) VALUES (?, ?)"
            );
            
            foreach ($_POST['permissions'] as $permissionId) {
                $permissionStmt->execute([$adminId, $permissionId]);
            }
        }
        
        $successMessage = 'Administrator updated successfully!';
        
        // Refresh admin data
        $admin = $db->query("SELECT * FROM " . DB_PREFIX . "admins WHERE id = ?", [$adminId])->first();
    }
}

// Get current permissions for this admin
$adminPermissions = $db->query(
    "SELECT permission_id FROM " . DB_PREFIX . "admin_permissions WHERE admin_id = ?", 
    [$adminId]
)->results();

$adminPermissionIds = array_column($adminPermissions, 'permission_id');

// Get all available permissions
$permissions = $db->query("SELECT * FROM " . DB_PREFIX . "permissions ORDER BY name")->results();
?>

<div class="max-w-3xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-900">관리자 수정</h2>
        <a href="index.php?page=admins" class="text-indigo-600 hover:text-indigo-800">
            <i class="fas fa-arrow-left mr-1"></i> 관리자 목록으로
        </a>
    </div>
    
    <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-400"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">
                        Please fix the following errors:
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <ul class="list-disc pl-5 space-y-1">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
        <form method="POST" action="">
            <div class="px-4 py-5 sm:p-6 space-y-6">
                <!-- Basic Information -->
                <div>
                    <h3 class="text-lg leading-6 font-medium text-gray-900">기본 정보</h3>
                    <p class="mt-1 text-sm text-gray-500">관리자의 정보를 수정하세요.</p>
                </div>
                
                <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                    <div class="sm:col-span-3">
                        <label for="full_name" class="block text-sm font-medium text-gray-700">이름</label>
                        <input type="text" name="full_name" id="full_name" required
                               value="<?php $___n = $_POST['full_name'] ?? ($admin->full_name ?? ($admin->name ?? '')); echo htmlspecialchars($___n); ?>"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                    
                    <div class="sm:col-span-3">
                        <label for="username" class="block text-sm font-medium text-gray-700">아이디</label>
                        <input type="text" name="username" id="username" required
                               value="<?php echo htmlspecialchars($_POST['username'] ?? $admin->username); ?>"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                    
                    <div class="sm:col-span-4">
                        <label for="email" class="block text-sm font-medium text-gray-700">이메일</label>
                        <input type="email" name="email" id="email" required
                               value="<?php echo htmlspecialchars($_POST['email'] ?? $admin->email); ?>"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                    
                    <div class="sm:col-span-2">
                        <label for="status" class="block text-sm font-medium text-gray-700">상태</label>
                        <select id="status" name="status"
                                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                            <option value="active" <?php echo ($_POST['status'] ?? $admin->status) === 'active' ? 'selected' : ''; ?>>활성</option>
                            <option value="inactive" <?php echo ($_POST['status'] ?? $admin->status) === 'inactive' ? 'selected' : ''; ?>>비활성</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="role" class="block text-sm font-medium text-gray-700">역할(Role)</label>
                        <select id="role" name="role"
                                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                            <?php $curRole = $_POST['role'] ?? ($admin->role ?? (in_array('admin',$roleOptions,true)?'admin':($roleOptions[0]??'')));
                            foreach ($roleOptions as $opt) {
                                $sel = ($curRole === $opt) ? 'selected' : '';
                                echo "<option value=\"".htmlspecialchars($opt,ENT_QUOTES)."\" $sel>".htmlspecialchars($opt)."</option>";
                            }
                            ?>
                        </select>
                        <p class="mt-1 text-xs text-gray-500">역할은 DB ENUM 허용값만 표시됩니다.</p>
                    </div>
                    
                    <div class="sm:col-span-3">
                        <label for="password" class="block text-sm font-medium text-gray-700">새 비밀번호</label>
                        <input type="password" name="password" id="password"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <p class="mt-1 text-xs text-gray-500">Leave blank to keep current password</p>
                    </div>
                    
                    <div class="sm:col-span-3">
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700">새 비밀번호 확인</label>
                        <input type="password" name="confirm_password" id="confirm_password"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                </div>
                
                <!-- Permissions -->
                <div class="pt-6 border-t border-gray-200">
                    <div class="mb-4">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">권한</h3>
                        <p class="mt-1 text-sm text-gray-500">해당 관리자에게 부여할 권한을 선택하세요.</p>
                    </div>
                    
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <?php foreach ($permissions as $permission): ?>
                            <div class="relative flex items-start">
                                <div class="flex items-center h-5">
                                    <input id="permission-<?php echo $permission->id; ?>" name="permissions[]" 
                                           type="checkbox" value="<?php echo $permission->id; ?>"
                                           class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded"
                                           <?php echo in_array($permission->id, $adminPermissionIds) ? 'checked' : ''; ?>>
                                </div>
                                <div class="ml-3 text-sm">
                                    <label for="permission-<?php echo $permission->id; ?>" class="font-medium text-gray-700">
                                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $permission->name))); ?>
                                    </label>
                                    <p class="text-gray-500"><?php echo htmlspecialchars($permission->description); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Last Login -->
                <div class="pt-4 border-t border-gray-200">
                    <p class="text-sm text-gray-500">
                        <span class="font-medium">마지막 로그인:</span> 
                        <?php echo $admin->last_login ? date('Y-m-d H:i', strtotime($admin->last_login)) : '기록 없음'; ?>
                    </p>
                    <p class="text-sm text-gray-500 mt-1">
                        <span class="font-medium">생성일:</span> 
                        <?php echo date('Y-m-d', strtotime($admin->created_at)); ?>
                    </p>
                </div>
            </div>
            
            <div class="px-4 py-3 bg-gray-50 text-right sm:px-6">
                <button type="button" onclick="window.history.back()" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    취소
                </button>
                <button type="submit" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    관리자 수정
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
