<?php
/**
 * Core Database Connection Helper
 * Establishes a secure connection to MySQL using PDO with exception error reporting.
 */

if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
} else {
    // Fallback for group members pulling the repo for the first time
    $db_config = [
        'host'    => '127.0.0.1',
        'db'      => 'healthcare_db',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4'
    ];
}

$dsn = "mysql:host={$db_config['host']};dbname={$db_config['db']};charset={$db_config['charset']}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_config['user'], $db_config['pass'], $options);
} catch (\PDOException $e) {
    // In production, log this and display a friendly message. For development/academic purposes, show exception details.
    die("Database Connection Failed: " . htmlspecialchars($e->getMessage()));
}
?>
