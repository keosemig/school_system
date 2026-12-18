<?php
/**
 * Database configuration + PDO singleton.
 * For production (cPanel / InfinityFree), either create config/db.local.php
 * (git-ignored) defining these constants, or update the defaults below.
 */
if (is_file(__DIR__ . '/db.local.php')) {
    require_once __DIR__ . '/db.local.php';
}
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'school_sms_db');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

// Auto-detect the URL path of the project folder (works at web root, sub-folder, Windows, or php -S).
$__docRoot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$__proj    = rtrim(str_replace('\\', '/', (string) realpath(__DIR__ . '/..')), '/');
$__base    = ($__docRoot !== '' && stripos($__proj, $__docRoot) === 0)
    ? substr($__proj, strlen($__docRoot))
    : '';
define('BASE_URL', rtrim($__base, '/'));

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed. Please check config/db.php.');
        }
    }
    return $pdo;
}
