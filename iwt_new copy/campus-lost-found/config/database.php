<?php
/**
 * Database Configuration & Secure Session Bootstrap
 * CampusTrace - Dynamic Lost & Found Campus Board
 */

declare(strict_types=1);

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

// Compute base URL path dynamically so app works cleanly in XAMPP subdirectories
// (e.g., http://localhost/campus-lost-found/) OR virtual host root (http://localhost:8000/)
if (!defined('BASE_PATH')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRootReal = realpath(APP_ROOT);
    $computedBase = '';

    if ($docRoot && $appRootReal) {
        $docRootNorm = str_replace('\\', '/', rtrim($docRoot, '/\\'));
        $appRootNorm = str_replace('\\', '/', rtrim($appRootReal, '/\\'));
        if (str_starts_with($appRootNorm, $docRootNorm)) {
            $computedBase = substr($appRootNorm, strlen($docRootNorm));
        }
    }

    if ($computedBase === '' || $computedBase === false) {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        if (preg_match('#^(.*)/(user|admin)/[^/]+$#', $scriptName, $m)) {
            $computedBase = $m[1];
        } elseif (preg_match('#^(.*)/[^/]+$#', $scriptName, $m)) {
            $computedBase = $m[1];
        } else {
            $computedBase = '';
        }
    }

    $computedBase = rtrim((string)$computedBase, '/');
    define('BASE_PATH', $computedBase);
}

// Database credentials (XAMPP default: localhost / root / empty password)
define('DB_HOST', getenv('CAMPUS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('CAMPUS_DB_PORT') ?: '3306');
define('DB_NAME', getenv('CAMPUS_DB_NAME') ?: 'campus_lost_found');
define('DB_USER', getenv('CAMPUS_DB_USER') ?: 'root');
define('DB_PASS', getenv('CAMPUS_DB_PASS') !== false ? getenv('CAMPUS_DB_PASS') : '');
define('DB_SOCKET', getenv('CAMPUS_DB_SOCKET') ?: '');

// Start hardened PHP session if not running in CLI without session need
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_PATH !== '' ? BASE_PATH . '/' : '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('CAMPUS_LF_SID');
    session_start();
}

/**
 * Returns a shared PDO instance connected to campus_lost_found.
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if (DB_SOCKET !== '') {
        $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=utf8mb4', DB_SOCKET, DB_NAME);
    } else {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    }

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            throw $e;
        }
        http_response_code(503);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Connection Error</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}'
            . '.box{max-width:540px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:32px;box-shadow:0 8px 24px rgba(15,23,42,.06);}'
            . 'h1{margin:0 0 12px;font-size:20px;color:#0f172a;}p{margin:0 0 12px;color:#475569;line-height:1.6;}code{background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:13px;}</style></head>'
            . '<body><div class="box"><h1>Unable to Connect to Campus Database</h1>'
            . '<p>Please make sure MySQL/MariaDB is running in XAMPP and you have imported <code>database/database.sql</code> into the <code>campus_lost_found</code> database.</p>'
            . '<p>Check credentials inside <code>config/database.php</code> if your MySQL server uses a non-default password or port.</p>'
            . '</div></body></html>';
        exit;
    }
}
