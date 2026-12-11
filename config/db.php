<?php
/**
 * Database configuration + PDO singleton.
 * Update these four constants for production (cPanel).
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'school_sms_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Auto-detect the URL path of the project folder (works at web root or in a sub-folder).
$__docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$__proj    = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
define('BASE_URL', rtrim(str_replace($__docRoot, '', $__proj), '/'));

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
