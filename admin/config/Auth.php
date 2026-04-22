<?php
/**
 * Auth.php (Admin)
 *
 * 간단한 인증 헬퍼. 세션을 사용하여 로그인 상태를 확인합니다.
 *
 * 사용처: admin/index.php
 *   $db = Database::getInstance(); // Database 싱글톤 (PDO 래퍼)
 *   $auth = new Auth($db);
 */

require_once __DIR__ . '/Database.php';

class Auth
{
    /** @var PDO */
    protected PDO $pdo;

    public function __construct(Database $db)
    {
        // 세션이 시작되어 있지 않다면 시작
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $this->pdo = $db->getConnection();
    }

    /**
     * 로그인 여부
     */
    public function isLoggedIn(): bool
    {
        return !empty($_SESSION['admin_user']);
    }

    /**
     * 현재 사용자 정보 (세션 저장값을 그대로 반환)
     */
    public function user(): ?object
    {
        if (empty($_SESSION['admin_user'])) return null;
        // 객체 형태로 반환 (sidebar 등에서 -> 접근 사용)
        return (object)$_SESSION['admin_user'];
    }

    /**
     * 로그인 처리 (예시 수준)
     * 실제 구현에서는 사용자 테이블에서 비밀번호 해시 검증을 수행해야 합니다.
     */
    public function login(string $username, string $password): bool
    {
        // 관리자 테이블 스키마에 맞게 로그인 처리
        // database/schema.sql 의 `botanical_admins` 테이블을 사용합니다.
        try {
            $stmt = $this->pdo->prepare('SELECT id, username, password, name, role, status FROM botanical_admins WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && $row['status'] === 'active' && password_verify($password, $row['password'])) {
                $_SESSION['admin_user'] = [
                    'id' => $row['id'],
                    'username' => $row['username'],
                    'display_name' => $row['name'] ?? $row['username'],
                    'role' => $row['role'] ?? 'admin',
                ];
                // 마지막 로그인 갱신
                try {
                    $upd = $this->pdo->prepare('UPDATE botanical_admins SET last_login = NOW(), last_ip = ? WHERE id = ?');
                    $upd->execute([$_SERVER['REMOTE_ADDR'] ?? null, $row['id']]);
                } catch (Throwable $ie) {
                    // ignore update failures but log
                    error_log('Auth login update warn: ' . $ie->getMessage());
                }
                return true;
            }
        } catch (Throwable $e) {
            error_log('Auth login error: ' . $e->getMessage());
        }
        return false;
    }

    /**
     * 로그아웃
     */
    public function logout(): void
    {
        unset($_SESSION['admin_user']);
    }

    /**
     * 권한 체크: 단순 역할 기반 권한 부여
     * perm 예: 'manage_admins'
     */
    public function hasPermission(string $perm): bool
    {
        $user = $this->user();
        if (!$user) return false;
        $role = $user->role ?? 'editor';

        // 기본 권한 맵
        $map = [
            'manage_admins' => ['super','admin'],
        ];
        if (!isset($map[$perm])) return false;
        return in_array($role, $map[$perm], true);
    }
}
