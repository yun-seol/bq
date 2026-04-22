<?php
/**
 * Database.php (Front)
 *
 * PDO 싱글톤 래퍼. /front/config/config.php 에 정의된
 * DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_PORT, DB_CHARSET 를 사용합니다.
 */

require_once __DIR__ . '/config.php';

if (!class_exists('Database')) {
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
                throw new RuntimeException('DB 접속 정보가 구성되지 않았습니다. /front/config/config.php 를 확인하세요.');
            }

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $this->connection = new PDO($dsn, $user, $pass, $options);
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

        public function query(string $sql, array $params = []): DBResult
        {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($params);
            return new DBResult($stmt);
        }

        public function beginTransaction(): bool { return $this->getConnection()->beginTransaction(); }
        public function commit(): bool { return $this->getConnection()->commit(); }
        public function rollBack(): bool { return $this->getConnection()->rollBack(); }
        public function lastInsertId(): string { return $this->getConnection()->lastInsertId(); }
    }
}

if (!class_exists('DBResult')) {
    class DBResult
    {
        private PDOStatement $stmt;

        public function __construct(PDOStatement $stmt)
        {
            $this->stmt = $stmt;
        }

        public function results(): array { return $this->stmt->fetchAll(); }
        public function first(): ?object { $row = $this->stmt->fetch(); return $row === false ? null : $row; }
    }
}
