<?php
/**
 * config/config.php
 * Central configuration + PDO connection.
 * Edit the DB_* constants to match your environment.
 */

declare(strict_types=1);

/* ---------- Database ---------- */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'softbiz');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/* ---------- App ---------- */
define('APP_NAME', 'SoftBiz');
// Auto-detect base URL path so the app works from any sub-folder.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseGuess = preg_replace('#/(admin|user)$#', '', $scriptDir);
define('BASE_URL', rtrim($baseGuess === '/' ? '' : $baseGuess, '/'));

/* ---------- Error reporting (dev) ---------- */
error_reporting(E_ALL);
ini_set('display_errors', '1'); // set to 0 in production

/* ---------- PDO ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        die('Database connection failed. Check config/config.php — ' . htmlspecialchars($e->getMessage()));
    }
    return $pdo;
}
