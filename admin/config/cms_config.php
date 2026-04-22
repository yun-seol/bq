<?php
/**
 * cms_config.php (compat layer)
 * 관리자 CMS 기능에서 사용하던 getCMSConnection(), CMS_TABLE_* 상수를
 * 현재 Admin DB 설정(/admin/config/config.php + /admin/config/Database.php)으로 매핑합니다.
 */

// Admin DB 설정 불러오기
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Database.php';

if (!function_exists('getCMSConnection')) {
    function getCMSConnection(): PDO
    {
        return Database::getInstance()->getConnection();
    }
}

// CMS 테이블 상수 매핑 (botanical_ 프리픽스로 운영)
if (!defined('CMS_TABLE_MENUS')) {
    define('CMS_TABLE_MENUS', DB_PREFIX . 'menus'); // botanical_menus
}
if (!defined('CMS_TABLE_PAGES')) {
    // 페이지 컨텐츠 테이블이 없다면 사용처에서 예외 없이 건너뛰도록 유의
    define('CMS_TABLE_PAGES', DB_PREFIX . 'pages'); // botanical_pages (없을 수 있음)
}

