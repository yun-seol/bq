<?php
$pageTitle = '관리자 추가';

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

try {
    $tblAdmins = DB_PREFIX . 'admins';
    $idCol = $db->query("SHOW COLUMNS FROM `{$tblAdmins}` LIKE 'id'")->first();
    if ($idCol && stripos((string)($idCol->Extra ?? ''), 'auto_increment') === false) {
        $hasPk = null;
        try { $hasPk = $db->query("SHOW INDEX FROM `{$tblAdmins}` WHERE Key_name='PRIMARY'")->first(); } catch (Throwable $e) { $hasPk = null; }
        if (!$hasPk) {
            // Try combined add PK + AUTO_INCREMENT in one ALTER
            try {
                $db->query("ALTER TABLE `{$tblAdmins}` MODIFY COLUMN `id` INT NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (`id`)");
            } catch (Throwable $e1) {
                // Fallback: add PK then set AI
                try { $db->query("ALTER TABLE `{$tblAdmins}` ADD PRIMARY KEY (`id`)"); } catch (Throwable $e2) {}
                try { $db->query("ALTER TABLE `{$tblAdmins}` MODIFY COLUMN `id` INT NOT NULL AUTO_INCREMENT"); } catch (Throwable $e3) {}
            }
        } else {
            // Primary key exists; ensure AUTO_INCREMENT
            try { $db->query("ALTER TABLE `{$tblAdmins}` MODIFY COLUMN `id` INT NOT NULL AUTO_INCREMENT"); } catch (Throwable $e4) {}
        }
    }
    $tblAdminPerm = DB_PREFIX . 'admin_permissions';
    $idCol2 = $db->query("SHOW COLUMNS FROM `{$tblAdminPerm}` LIKE 'id'")->first();
    if ($idCol2 && stripos((string)($idCol2->Extra ?? ''), 'auto_increment') === false) {
        $hasPk2 = null;
        try { $hasPk2 = $db->query("SHOW INDEX FROM `{$tblAdminPerm}` WHERE Key_name='PRIMARY'")->first(); } catch (Throwable $e) { $hasPk2 = null; }
        if (!$hasPk2) {
            try {
                $db->query("ALTER TABLE `{$tblAdminPerm}` MODIFY COLUMN `id` INT NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (`id`)");
            } catch (Throwable $e1) {
                try { $db->query("ALTER TABLE `{$tblAdminPerm}` ADD PRIMARY KEY (`id`)"); } catch (Throwable $e2) {}
                try { $db->query("ALTER TABLE `{$tblAdminPerm}` MODIFY COLUMN `id` INT NOT NULL AUTO_INCREMENT"); } catch (Throwable $e3) {}
            }
        } else {
            try { $db->query("ALTER TABLE `{$tblAdminPerm}` MODIFY COLUMN `id` INT NOT NULL AUTO_INCREMENT"); } catch (Throwable $e4) {}
        }
    }
} catch (Throwable $e) {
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
    // ENUM 허용값 내에서만 선택, 기본값은 'admin' 또는 첫 항목
    $defaultRole = in_array('admin', $roleOptions, true) ? 'admin' : ($roleOptions[0] ?? 'admin');
    $role = $_POST['role'] ?? $defaultRole;
    if (!in_array($role, $roleOptions, true)) { $role = $defaultRole; }
    
    // Validate full name
    if (empty($fullName)) {
        $errors[] = 'Full name is required';
    }
    
    // Validate username
    if (empty($username)) {
        $errors[] = 'Username is required';
    } else {
        // Check if username already exists
        $existing = $db->query("SELECT id FROM " . DB_PREFIX . "admins WHERE username = ?", [$username])->first();
        if ($existing) {
            $errors[] = 'Username already exists';
        }
    }
    
    // Validate email
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    } else {
        // Check if email already exists
        $existing = $db->query("SELECT id FROM " . DB_PREFIX . "admins WHERE email = ?", [$email])->first();
        if ($existing) {
            $errors[] = 'Email already exists';
        }
    }
    
    // Validate password
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match';
    }
    
    // If no errors, create the admin
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // 실제 스키마의 이름 컬럼 확인: full_name 또는 name (SHOW COLUMNS 기반으로 보다 호환성 있게)
        $nameColumn = null;
        try {
            $hasFull = $db->query("SHOW COLUMNS FROM `".DB_PREFIX."admins` LIKE 'full_name'")->first();
            if ($hasFull) { $nameColumn = 'full_name'; }
            else {
                $hasName = $db->query("SHOW COLUMNS FROM `".DB_PREFIX."admins` LIKE 'name'")->first();
                if ($hasName) { $nameColumn = 'name'; }
            }
        } catch (Throwable $e) { $nameColumn = null; }

        // role 컬럼 존재 여부 확인 (위 roleOptions 계산으로 사실상 존재여부 포함)
        $hasRole = false;
        try {
            $colRole = $db->query("SHOW COLUMNS FROM `".DB_PREFIX."admins` LIKE 'role'")->first();
            $hasRole = (bool)$colRole;
        } catch (Throwable $e) { $hasRole = false; }

        // 동적 INSERT 구문 구성
        $cols = ['username','password','email','status'];
        $vals = [$username, $hashedPassword, $email, $status];
        if ($nameColumn) { array_splice($cols, 3, 0, [$nameColumn]); array_splice($vals, 3, 0, [$fullName]); }
        if ($hasRole) { $cols[] = 'role'; $vals[] = $role; }

        $colSql = implode(', ', $cols);
        $phSql = implode(', ', array_fill(0, count($cols), '?'));
        $sql = "INSERT INTO " . DB_PREFIX . "admins ($colSql) VALUES ($phSql)";
        $insertOk = false;
        $adminId = null;
        try {
            $db->query($sql, $vals);
            $adminId = $db->lastInsertId();
            $insertOk = true;
        } catch (Throwable $e) {
            // Fallback 1: if id has no default (no AUTO_INCREMENT), insert with explicit next id
            try {
                $nidObj = $db->query("SELECT COALESCE(MAX(id),0)+1 AS nid FROM " . DB_PREFIX . "admins")->first();
                $nid = (int)($nidObj->nid ?? 1);
                $colsId = array_merge(['id'], $cols);
                $valsId = array_merge([$nid], $vals);
                $phId = implode(', ', array_fill(0, count($colsId), '?'));
                $sqlId = "INSERT INTO " . DB_PREFIX . "admins (" . implode(', ', $colsId) . ") VALUES (" . $phId . ")";
                $db->query($sqlId, $valsId);
                $adminId = (string)$nid;
                $insertOk = true;
            } catch (Throwable $e0) {
                // continue to schema-based fallbacks
            }
            // 최후의 안전장치: 존재하는 이름 컬럼을 포함하여 재시도 (SHOW COLUMNS 재확인)
            $fallbackNameCol = null;
            try {
                $c1 = $db->query("SHOW COLUMNS FROM `".DB_PREFIX."admins` LIKE 'full_name'")->first();
                if ($c1) { $fallbackNameCol = 'full_name'; }
                else {
                    $c2 = $db->query("SHOW COLUMNS FROM `".DB_PREFIX."admins` LIKE 'name'")->first();
                    if ($c2) { $fallbackNameCol = 'name'; }
                }
            } catch (Throwable $ie) { /* ignore */ }

            if ($fallbackNameCol) {
                $cols2 = ['username','password','email',$fallbackNameCol,'status'];
                $vals2 = [$username, $hashedPassword, $email, $fullName, $status];
                try {
                    $rc = $db->query("SHOW COLUMNS FROM `".DB_PREFIX."admins` LIKE 'role'")->first();
                    if ($rc) { $cols2[] = 'role'; $vals2[] = $role; }
                } catch (Throwable $ie) { /* ignore */ }
                $sql2 = "INSERT INTO " . DB_PREFIX . "admins (".implode(', ',$cols2).") VALUES (".implode(', ', array_fill(0,count($cols2),'?')).")";
                try {
                    $db->query($sql2, $vals2);
                    $adminId = $db->lastInsertId();
                    $insertOk = true;
                } catch (Throwable $e2) {
                    // Fallback 2: explicit id with fallback columns
                    try {
                        $nidObj2 = $db->query("SELECT COALESCE(MAX(id),0)+1 AS nid FROM " . DB_PREFIX . "admins")->first();
                        $nid2 = (int)($nidObj2->nid ?? 1);
                        $cols2id = array_merge(['id'], $cols2);
                        $vals2id = array_merge([$nid2], $vals2);
                        $sql2id = "INSERT INTO " . DB_PREFIX . "admins (".implode(', ',$cols2id).") VALUES (".implode(', ', array_fill(0,count($cols2id),'?')).")";
                        $db->query($sql2id, $vals2id);
                        $adminId = (string)$nid2;
                        $insertOk = true;
                    } catch (Throwable $e2b) {
                        $insertOk = false;
                    }
                }
            } else {
                // 이름 컬럼이 전혀 없을 때만 최소 컬럼으로 저장
                try {
                    $db->query(
                        "INSERT INTO " . DB_PREFIX . "admins (username, password, email, status) VALUES (?, ?, ?, ?)",
                        [$username, $hashedPassword, $email, $status]
                    );
                    $adminId = $db->lastInsertId();
                    $insertOk = true;
                } catch (Throwable $e3) {
                    // Fallback 3: explicit id with minimal column set
                    try {
                        $nidObj3 = $db->query("SELECT COALESCE(MAX(id),0)+1 AS nid FROM " . DB_PREFIX . "admins")->first();
                        $nid3 = (int)($nidObj3->nid ?? 1);
                        $db->query(
                            "INSERT INTO " . DB_PREFIX . "admins (id, username, password, email, status) VALUES (?, ?, ?, ?, ?)",
                            [$nid3, $username, $hashedPassword, $email, $status]
                        );
                        $adminId = (string)$nid3;
                        $insertOk = true;
                    } catch (Throwable $e3b) {
                        $insertOk = false;
                    }
                }
            }
        }

        if (!$insertOk || !$adminId) {
            $errors[] = 'Failed to create administrator (DB insert)';
        }

        if (empty($errors)) {
            // Assign permissions if any
            if (isset($_POST['permissions']) && is_array($_POST['permissions'])) {
                foreach ($_POST['permissions'] as $permissionId) {
                    try {
                        $permissionStmt = $db->getConnection()->prepare(
                            "INSERT INTO " . DB_PREFIX . "admin_permissions (admin_id, permission_id) VALUES (?, ?)"
                        );
                        $permissionStmt->execute([$adminId, $permissionId]);
                    } catch (Throwable $pe) {
                        // If id has no default, insert with explicit id
                        try {
                            $nidObjP = $db->query("SELECT COALESCE(MAX(id),0)+1 AS nid FROM " . DB_PREFIX . "admin_permissions")->first();
                            $nidP = (int)($nidObjP->nid ?? 1);
                            $db->query(
                                "INSERT INTO " . DB_PREFIX . "admin_permissions (id, admin_id, permission_id) VALUES (?, ?, ?)",
                                [$nidP, $adminId, $permissionId]
                            );
                        } catch (Throwable $pe2) { /* ignore individual permission failures */ }
                    }
                }
            }
            $successMessage = 'Administrator created successfully!';
            header('Location: index.php?page=admins&created=1');
            exit;
        }
    }
}

include __DIR__ . '/../../includes/header.php';

// Get all available permissions
$permissions = $db->query("SELECT * FROM " . DB_PREFIX . "permissions ORDER BY name")->results();
?>

<div class="max-w-3xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-900">관리자 추가</h2>
        <a href="index.php?page=admins" class="text-indigo-600 hover:text-indigo-800">
            <i class="fas fa-arrow-left mr-1"></i> Back to Administrators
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
                    <p class="mt-1 text-sm text-gray-500">관리자의 기본 정보를 입력하세요.</p>
                </div>
                
                <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                    <div class="sm:col-span-3">
                        <label for="full_name" class="block text-sm font-medium text-gray-700">이름</label>
                        <input type="text" name="full_name" id="full_name" required
                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                    
                    <div class="sm:col-span-3">
                        <label for="username" class="block text-sm font-medium text-gray-700">아이디</label>
                        <input type="text" name="username" id="username" required
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                    
                    <div class="sm:col-span-4">
                        <label for="email" class="block text-sm font-medium text-gray-700">이메일</label>
                        <input type="email" name="email" id="email" required
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                    
                    <div class="sm:col-span-2">
                        <label for="status" class="block text-sm font-medium text-gray-700">상태</label>
                        <select id="status" name="status"
                                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                            <option value="active" <?php echo ($_POST['status'] ?? '') === 'active' ? 'selected' : ''; ?>>활성</option>
                            <option value="inactive" <?php echo ($_POST['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>비활성</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="role" class="block text-sm font-medium text-gray-700">역할(Role)</label>
                        <select id="role" name="role"
                                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                            <?php $curRoleSel = $_POST['role'] ?? (in_array('admin',$roleOptions,true)?'admin':($roleOptions[0]??''));
                            foreach ($roleOptions as $opt) {
                                $sel = ($curRoleSel === $opt) ? 'selected' : '';
                                echo "<option value=\"".htmlspecialchars($opt,ENT_QUOTES)."\" $sel>".htmlspecialchars($opt)."</option>";
                            }
                            ?>
                        </select>
                        <p class="mt-1 text-xs text-gray-500">역할은 DB ENUM 허용값만 표시됩니다.</p>
                    </div>
                    
                    <div class="sm:col-span-3">
                        <label for="password" class="block text-sm font-medium text-gray-700">비밀번호</label>
                        <input type="password" name="password" id="password" required
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <p class="mt-1 text-xs text-gray-500">Minimum 8 characters</p>
                    </div>
                    
                    <div class="sm:col-span-3">
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700">비밀번호 확인</label>
                        <input type="password" name="confirm_password" id="confirm_password" required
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
                                           <?php echo (in_array($permission->id, $_POST['permissions'] ?? [])) ? 'checked' : ''; ?>>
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
            </div>
            
            <div class="px-4 py-3 bg-gray-50 text-right sm:px-6">
                <button type="button" onclick="window.history.back()" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    취소
                </button>
                <button type="submit" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    관리자 저장
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
