<?php
/**
 * Security Module
 * Handles input sanitization, CSRF protection, SQL injection prevention, and security headers
 */

class SecurityManager {
    private $config;
    private $csrfTokens = [];
    private $rateLimits = [];
    
    public function __construct($config = []) {
        $this->config = array_merge([
            'csrf_token_lifetime' => 3600,
            'rate_limit_requests' => 100,
            'rate_limit_window' => 3600,
            'session_timeout' => 1800,
            'max_login_attempts' => 5,
            'lockout_duration' => 900,
            'allowed_file_types' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'],
            'max_file_size' => 5242880,
            'password_min_length' => 8
        ], $config);
        
        $this->initializeSecurity();
    }
    
    private function initializeSecurity() {
        $this->startSecureSession();
        $this->setSecurityHeaders();
        $this->initializeRateLimit();
        $this->cleanExpiredTokens();
    }
    
    private function startSecureSession() {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_secure', '1');
            ini_set('session.cookie_samesite', 'Strict');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.gc_maxlifetime', $this->config['session_timeout']);
            
            session_name('NEWYUNSL_SESSION');
            session_start();
            
            if (!isset($_SESSION['created'])) {
                $_SESSION['created'] = time();
            } else if (time() - $_SESSION['created'] > 300) {
                session_regenerate_id(true);
                $_SESSION['created'] = time();
            }
            
            if (isset($_SESSION['last_activity']) && 
                (time() - $_SESSION['last_activity'] > $this->config['session_timeout'])) {
                session_unset();
                session_destroy();
                session_start();
            }
            $_SESSION['last_activity'] = time();
        }
    }
    
    private function setSecurityHeaders() {
        if (!headers_sent()) {
            header("Content-Security-Policy: default-src 'self'; " .
                   "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://apis.google.com; " .
                   "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
                   "font-src 'self' https://fonts.gstatic.com; " .
                   "img-src 'self' data: https: blob:; " .
                   "connect-src 'self'; " .
                   "frame-ancestors 'none'; " .
                   "base-uri 'self'; " .
                   "form-action 'self'");
            
            header('X-Frame-Options: DENY');
            header('X-Content-Type-Options: nosniff');
            header('X-XSS-Protection: 1; mode=block');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
            
            if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
                header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
            }
            
            header_remove('X-Powered-By');
            header_remove('Server');
        }
    }
    
    public function generateCSRFToken($formName = 'default') {
        $token = bin2hex(random_bytes(32));
        $this->csrfTokens[$formName] = [
            'token' => $token,
            'expires' => time() + $this->config['csrf_token_lifetime']
        ];
        
        $_SESSION['csrf_tokens'][$formName] = $this->csrfTokens[$formName];
        return $token;
    }
    
    public function validateCSRFToken($token, $formName = 'default') {
        if (isset($_SESSION['csrf_tokens'][$formName])) {
            $storedToken = $_SESSION['csrf_tokens'][$formName];
            
            if (time() > $storedToken['expires']) {
                unset($_SESSION['csrf_tokens'][$formName]);
                return false;
            }
            
            if (hash_equals($storedToken['token'], $token)) {
                unset($_SESSION['csrf_tokens'][$formName]);
                return true;
            }
        }
        
        return false;
    }
    
    private function cleanExpiredTokens() {
        if (isset($_SESSION['csrf_tokens'])) {
            $currentTime = time();
            foreach ($_SESSION['csrf_tokens'] as $formName => $tokenData) {
                if ($currentTime > $tokenData['expires']) {
                    unset($_SESSION['csrf_tokens'][$formName]);
                }
            }
        }
    }
    
    public function sanitizeInput($input, $type = 'string') {
        if (is_array($input)) {
            return array_map(function($item) use ($type) {
                return $this->sanitizeInput($item, $type);
            }, $input);
        }
        
        switch ($type) {
            case 'string':
                return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
            case 'email':
                return filter_var(trim($input), FILTER_SANITIZE_EMAIL);
            case 'url':
                return filter_var(trim($input), FILTER_SANITIZE_URL);
            case 'int':
                return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
            case 'float':
                return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            case 'phone':
                return preg_replace('/[^0-9\-\(\)\+\s]/', '', trim($input));
            case 'alphanumeric':
                return preg_replace('/[^a-zA-Z0-9]/', '', trim($input));
            case 'filename':
                return preg_replace('/[^a-zA-Z0-9._\-]/', '', trim($input));
            default:
                return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
        }
    }
    
    public function validateInput($input, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $fieldRules) {
            $value = $input[$field] ?? null;
            
            foreach ($fieldRules as $rule) {
                $error = $this->validateField($value, $rule, $field);
                if ($error) {
                    $errors[$field][] = $error;
                }
            }
        }
        
        return $errors;
    }
    
    private function validateField($value, $rule, $fieldName) {
        $parts = explode(':', $rule);
        $ruleName = $parts[0];
        $parameter = $parts[1] ?? null;
        
        switch ($ruleName) {
            case 'required':
                if (empty($value)) {
                    return "{$fieldName}은(는) 필수 입력 항목입니다.";
                }
                break;
            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return "올바른 이메일 주소를 입력해주세요.";
                }
                break;
            case 'min_length':
                if (!empty($value) && strlen($value) < intval($parameter)) {
                    return "{$fieldName}은(는) 최소 {$parameter}자 이상이어야 합니다.";
                }
                break;
            case 'max_length':
                if (!empty($value) && strlen($value) > intval($parameter)) {
                    return "{$fieldName}은(는) 최대 {$parameter}자까지 입력 가능합니다.";
                }
                break;
            case 'numeric':
                if (!empty($value) && !is_numeric($value)) {
                    return "{$fieldName}은(는) 숫자만 입력 가능합니다.";
                }
                break;
        }
        
        return null;
    }
    
    private function initializeRateLimit() {
        $this->rateLimits = $_SESSION['rate_limits'] ?? [];
    }
    
    public function checkRateLimit($identifier = null) {
        if (!$identifier) {
            $identifier = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        }
        
        $currentTime = time();
        $windowStart = $currentTime - $this->config['rate_limit_window'];
        
        if (isset($this->rateLimits[$identifier])) {
            $this->rateLimits[$identifier] = array_filter(
                $this->rateLimits[$identifier],
                function($timestamp) use ($windowStart) {
                    return $timestamp > $windowStart;
                }
            );
        }
        
        $requestCount = count($this->rateLimits[$identifier] ?? []);
        
        if ($requestCount >= $this->config['rate_limit_requests']) {
            return false;
        }
        
        $this->rateLimits[$identifier][] = $currentTime;
        $_SESSION['rate_limits'] = $this->rateLimits;
        
        return true;
    }
    
    public function validateFileUpload($file) {
        $errors = [];
        
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            $errors[] = "파일이 업로드되지 않았습니다.";
            return $errors;
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "파일 업로드 중 오류가 발생했습니다.";
            return $errors;
        }
        
        if ($file['size'] > $this->config['max_file_size']) {
            $maxSizeMB = round($this->config['max_file_size'] / 1024 / 1024, 1);
            $errors[] = "파일 크기는 최대 {$maxSizeMB}MB까지 가능합니다.";
        }
        
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExtension, $this->config['allowed_file_types'])) {
            $allowedTypes = implode(', ', $this->config['allowed_file_types']);
            $errors[] = "허용되지 않은 파일 형식입니다. 허용 형식: {$allowedTypes}";
        }
        
        return $errors;
    }
    
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3,
        ]);
    }
    
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public function logSecurityEvent($event, $details = []) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'event' => $event,
            'details' => $details,
            'session_id' => session_id()
        ];
        
        $logFile = __DIR__ . '/../logs/security.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    }
}

// Helper functions
function initSecurity($config = []) {
    global $securityManager;
    $securityManager = new SecurityManager($config);
    return $securityManager;
}

function csrf_token($formName = 'default') {
    global $securityManager;
    return $securityManager ? $securityManager->generateCSRFToken($formName) : '';
}

function csrf_field($formName = 'default') {
    $token = csrf_token($formName);
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function verify_csrf($token = null, $formName = 'default') {
    global $securityManager;
    $token = $token ?? ($_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '');
    return $securityManager ? $securityManager->validateCSRFToken($token, $formName) : false;
}

function clean($input, $type = 'string') {
    global $securityManager;
    return $securityManager ? $securityManager->sanitizeInput($input, $type) : $input;
}
?>