<?php
/**
 * Database configuration + PDO singleton.
 * Priority: config/db.local.php -> environment variables (Render/Railway) -> local defaults.
 */
if (is_file(__DIR__ . '/db.local.php')) {
    require_once __DIR__ . '/db.local.php';
}
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: 'localhost'));
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306'));
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'school_sms_db'));
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root'));
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : ''));
if (!defined('DB_SSL'))  define('DB_SSL',  in_array(strtolower((string) (getenv('DB_SSL') ?: '')), ['1', 'true', 'yes', 'required'], true));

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
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        if (DB_SSL) {
            if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
                $ca = getenv('DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';
                if (is_file($ca)) {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
                }
            }
            if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }
        }
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed. Please check config/db.php or environment variables.');
        }
    }
    return $pdo;
}
