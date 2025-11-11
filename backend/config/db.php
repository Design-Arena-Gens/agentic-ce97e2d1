<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Create a configured PDO instance for the application.
 */
function getDatabaseConnection(): PDO
{
    $host = env('DB_HOST', '127.0.0.1');
    $port = (int) env('DB_PORT', 3306);
    $database = env('DB_DATABASE', 'core_app');
    $username = env('DB_USERNAME', 'core_user');
    $password = env('DB_PASSWORD', '');
    $charset = env('DB_CHARSET', 'utf8mb4');

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset);

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    return new PDO($dsn, $username, $password, $options);
}
