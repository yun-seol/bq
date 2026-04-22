<?php
/**
 * Database.php (Admin)
 *
 * PDO 싱글톤 래퍼. /admin/config/config.php 에 정의된
 * DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_PORT, DB_CHARSET 를 사용합니다.
 */

require_once __DIR__ . '/config.php';

class Database
{
    private static ?Database $instance = null;
    private ?PDO $connection = null;

    private function __construct()
    {
        $host = defined('DB_HOST') ? DB_HOST : '';
        $name = defined('DB_NAME') ? DB_NAME : '';
        $user = defined('DB_USER') ? DB_USER : '';
        $pass = defined('DB_PASS') ? DB_PASS : '';
        $port = defined('DB_PORT') ? DB_PORT : '3306';
        $charset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';

        if (!$host || !$name || !$user) {
            throw new RuntimeException('DB 접속 정보가 구성되지 않았습니다. /admin/config/config.php 를 확인하세요.');
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // 관리자 영역의 코드가 `$row->field` 형태로 접근하므로 객체 페치가 기본이어야 합니다.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $this->connection = new PDO($dsn, $user, $pass, $options);
        // 기본 타임존
        if (defined('APP_TIMEZONE') && APP_TIMEZONE) {
            date_default_timezone_set(APP_TIMEZONE);
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            throw new RuntimeException('DB 연결이 초기화되지 않았습니다.');
        }
        return $this->connection;
    }

    /**
     * 준비/실행을 포함한 쿼리 유틸리티. 관리자 영역 전반에서 사용하는 체이닝 인터페이스를 제공합니다.
     * 사용예: $db->query('SELECT ... WHERE id = ?', [$id])->first();
     */
    public function query(string $sql, array $params = []): DBResult
    {
        $stmt = $this->getConnection()->prepare($sql);
        // 명명된 파라미터나 위치 파라미터 모두 지원
        $stmt->execute($params);
        return new DBResult($stmt);
    }

    public function beginTransaction(): bool
    {
        return $this->getConnection()->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->getConnection()->commit();
    }

    public function rollBack(): bool
    {
        return $this->getConnection()->rollBack();
    }

    public function lastInsertId(): string
    {
        return $this->getConnection()->lastInsertId();
    }
}

/**
 * 간단한 결과 래퍼. results()와 first() 체이닝을 지원합니다.
 */
class DBResult
{
    private PDOStatement $stmt;

    public function __construct(PDOStatement $stmt)
    {
        $this->stmt = $stmt;
    }

    /** 전체 결과 배열 반환 (기본: 객체 배열) */
    public function results(): array
    {
        return $this->stmt->fetchAll();
    }

    /** 첫 행 반환, 없으면 null */
    public function first(): ?object
    {
        $row = $this->stmt->fetch();
        return $row === false ? null : $row;
    }
}
