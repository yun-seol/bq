<?php
/**
 * Admin configuration for database connection
 *
 * 환경변수 또는 상수로 DB 접속 정보를 설정합니다.
 * 이 파일은 반드시 서버에 맞게 편집하세요.
 */

 $baseDir = dirname(__DIR__, 2);
 $envLoaded = false;
 foreach ([dirname($baseDir).'/.env', $baseDir.'/.env'] as $envPath) {
   if (!$envLoaded && is_file($envPath) && is_readable($envPath)) {
     $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
     foreach ($lines as $line) {
       if ($line === '' || $line[0] === '#') continue;
       $pos = strpos($line, '=');
       if ($pos === false) continue;
       $key = trim(substr($line, 0, $pos));
       $val = trim(substr($line, $pos + 1));
       if ($key === '') continue;
       putenv($key.'='.$val);
       $_ENV[$key] = $val;
     }
     $envLoaded = true;
   }
 }

// 1) 환경변수에서 불러오기 (있으면 우선 사용)
$envHost = getenv('DB_HOST') ?: 'localhost';
$envName = getenv('DB_NAME') ?: 'plant';
$envUser = getenv('DB_USER') ?: 'plant';
$envPass = getenv('DB_PASS') ?: 'plant';
$envPort = getenv('DB_PORT') ?: '3306';
$envCharset = getenv('DB_CHARSET') ?: 'utf8mb4';

 $altHost = getenv('MYSQL_HOST') ?: getenv('MYSQLHOST') ?: null;
 $altName = getenv('MYSQL_DATABASE') ?: getenv('MYSQL_DB') ?: getenv('MYSQLDATABASE') ?: null;
 $altUser = getenv('MYSQL_USER') ?: getenv('MYSQLUSERNAME') ?: null;
 $altPass = getenv('MYSQL_PASSWORD') ?: getenv('MYSQLPWD') ?: null;
 $altPort = getenv('MYSQL_PORT') ?: getenv('MYSQLSERVICE_PORT') ?: null;
 $altCharset = getenv('MYSQL_CHARSET') ?: null;
 if ($altHost) { $envHost = $altHost; }
 if ($altName) { $envName = $altName; }
 if ($altUser) { $envUser = $altUser; }
 if ($altPass) { $envPass = $altPass; }
 if ($altPort) { $envPort = $altPort; }
 if ($altCharset) { $envCharset = $altCharset; }
 $dbUrl = getenv('DATABASE_URL') ?: getenv('CLEARDB_DATABASE_URL') ?: getenv('JAWSDB_URL') ?: getenv('JAWSDB_MARIA_URL') ?: getenv('PLANETSCALE_DATABASE_URL');
 if ($dbUrl) {
   $p = parse_url($dbUrl);
   if ($p !== false) {
     if (!empty($p['host'])) $envHost = $p['host'];
     if (!empty($p['port'])) $envPort = (string)$p['port'];
     if (!empty($p['user'])) $envUser = $p['user'];
     if (!empty($p['pass'])) $envPass = $p['pass'];
     if (!empty($p['path'])) { $nm = ltrim($p['path'], '/'); if ($nm !== '') $envName = $nm; }
     $q = [];
     if (!empty($p['query'])) { parse_str($p['query'], $q); }
     if (!empty($q['charset'])) { $envCharset = $q['charset']; }
   }
 }

// 2) 상수로 직접 설정 (이미 알려주신 DB 계정이 있다면 여기에 기입하세요)
// 예시)
// define('DB_HOST', '127.0.0.1');
// define('DB_NAME', 'mydb');
// define('DB_USER', 'myuser');
// define('DB_PASS', 'mypassword');
// define('DB_PORT', '3306');
// define('DB_CHARSET', 'utf8mb4');

// 이미 정의되어 있지 않다면 환경변수 값으로 정의
if (!defined('DB_HOST')) define('DB_HOST', $envHost);
if (!defined('DB_NAME')) define('DB_NAME', $envName);
if (!defined('DB_USER')) define('DB_USER', $envUser);
if (!defined('DB_PASS')) define('DB_PASS', $envPass);
if (!defined('DB_PORT')) define('DB_PORT', $envPort);
if (!defined('DB_CHARSET')) define('DB_CHARSET', $envCharset);

// 기본 타임존
if (!defined('APP_TIMEZONE')) define('APP_TIMEZONE', 'Asia/Seoul');

// 테이블 프리픽스 (DB 스키마의 테이블명이 `botanical_`로 시작하므로 기본값을 설정)
if (!defined('DB_PREFIX')) define('DB_PREFIX', 'botanical_');

// 게시판 및 CMS에서 사용할 프리픽스 별칭 (필요 시 DB_PREFIX와 다르게 운영 가능)
if (!defined('BOARD_PREFIX')) define('BOARD_PREFIX', DB_PREFIX);


