<?php
/**
 * TravelGenie PDO Database Connection & Configuration Helper
 */

declare(strict_types=1);

function tg_env(?string $key = null, $default = null)
{
    static $config = null;
    if ($config === null) {
        $envFile = __DIR__ . '/env.php';
        $exampleFile = __DIR__ . '/env.example.php';
        if (file_exists($envFile)) {
            $config = require $envFile;
        } elseif (file_exists($exampleFile)) {
            $config = require $exampleFile;
        } else {
            $config = [];
        }
    }
    if ($key === null) {
        return $config;
    }
    return $config[$key] ?? $default;
}

/**
 * Returns singleton PDO instance or throws a controlled RuntimeException on failure.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = tg_env('DB_HOST', '127.0.0.1');
    $port = tg_env('DB_PORT', '3306');
    $dbname = tg_env('DB_NAME', 'travelgenie');
    $user = tg_env('DB_USER', 'root');
    $pass = tg_env('DB_PASS', '');

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbname);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, (string) $user, (string) $pass, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[TravelGenie DB Error] ' . $e->getMessage());
        throw new RuntimeException('Database connection is currently unavailable. Verify MySQL is running and travelgenie.sql is imported.');
    }
}

/**
 * Non-throwing connectivity check for health & graceful fallback UI.
 */
function db_is_available(?string &$errorMessage = null): bool
{
    try {
        db()->query('SELECT 1');
        return true;
    } catch (Throwable $e) {
        $errorMessage = $e->getMessage();
        return false;
    }
}
