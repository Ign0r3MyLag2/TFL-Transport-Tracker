<?php
declare(strict_types=1);

require_once __DIR__ . '/config_loader.php';

try {
    $database = ign0r3_private_config()['database'] ?? [];
    $servername = (string) ($database['host'] ?? '127.0.0.1');
    $username = (string) ($database['username'] ?? '');
    $password = (string) ($database['password'] ?? '');
    $dbname = (string) ($database['name'] ?? 'tfl-ticket');
    $port = (int) ($database['port'] ?? 3306);

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli($servername, $username, $password, $dbname, $port);
    $conn->set_charset('utf8mb4');
} catch (Throwable $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The database is temporarily unavailable.');
}
