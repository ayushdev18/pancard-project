<?php
// config/database.php
// Reads configuration from .env file in project root

function loadEnv(string $path): void {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        // Skip comments and blank lines
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (!str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);
        // Remove surrounding quotes if present
        if (preg_match('/^(["\']).*\1$/', $value)) {
            $value = substr($value, 1, -1);
        }
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

// Load .env from project root (one level up from /config)
loadEnv(__DIR__ . '/../.env');

define('DB_HOST',        $_ENV['DB_HOST']        ?? 'localhost');
define('DB_USER',        $_ENV['DB_USER']        ?? 'root');
define('DB_PASS',        $_ENV['DB_PASS']        ?? '');
define('DB_NAME',        $_ENV['DB_NAME']        ?? 'pancards_db');
define('ADMIN_NAME',     $_ENV['ADMIN_NAME']     ?? 'System Admin');
define('ADMIN_EMAIL',    $_ENV['ADMIN_EMAIL']    ?? '');
define('ADMIN_PASSWORD', $_ENV['ADMIN_PASSWORD'] ?? '');

function getDBConnection(): PDO {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (\PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}
