<?php
/**
 * Database Connection & Application Configuration
 *
 * Configures PDO connection to XAMPP MySQL on port 3307
 * and defines Paystack Test Sandbox API constants.
 */

declare(strict_types=1);

// Database Credentials (XAMPP MySQL running on Port 3307)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_NAME', 'hostel_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

// Paystack Test Sandbox API Keys
// Replace these placeholders with your Paystack Dashboard test keys
define('PAYSTACK_PUBLIC_KEY', 'pk_test_replace_with_your_paystack_public_key');
define('PAYSTACK_SECRET_KEY', 'sk_test_replace_with_your_paystack_secret_key');

/**
 * Establish and return a singleton PDO connection.
 */
function get_db_connection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Database connection failed. Please verify MySQL is running on port 3307 and database "hostel_portal" exists.');
    }
}

$pdo = get_db_connection();

/**
 * Compute the project's base URL path dynamically (e.g. /ICT353-Group8-Hostel-Portal).
 */
function app_base_path(): string
{
    static $basePath = null;

    if ($basePath !== null) {
        return $basePath;
    }

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    $projectRoot = realpath(dirname(__DIR__));

    if ($docRoot !== false && $projectRoot !== false) {
        $normDoc = str_replace('\\', '/', $docRoot);
        $normProj = str_replace('\\', '/', $projectRoot);
        if (strpos($normProj, $normDoc) === 0) {
            $rel = substr($normProj, strlen($normDoc));
            $basePath = rtrim($rel, '/');
            return $basePath;
        }
    }

    // Fallback when running under CLI or custom server mapping
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = preg_replace('#/(public|actions)(/.*)?$#', '', $scriptName) ?? '';
    return rtrim($basePath, '/');
}

/**
 * Build a relative application URL from the project root.
 */
function app_url(string $path = ''): string
{
    $base = app_base_path();
    $cleanPath = ltrim($path, '/');
    return ($base === '' ? '' : $base) . '/' . $cleanPath;
}

/**
 * Build an absolute HTTP/HTTPS URL (required for Paystack callback_url).
 */
function full_app_url(string $path = ''): string
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . app_url($path);
}

/**
 * Check whether Paystack test keys have been replaced with real sandbox keys.
 */
function is_paystack_configured(): bool
{
    return PAYSTACK_SECRET_KEY !== ''
        && strpos(PAYSTACK_SECRET_KEY, 'replace_with_your') === false
        && strpos(PAYSTACK_PUBLIC_KEY, 'replace_with_your') === false;
}
