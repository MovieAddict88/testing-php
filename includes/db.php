<?php
// includes/db.php

// Check if the config file exists. If not, redirect to installer.
if (!file_exists(__DIR__ . '/../config.php')) {
    header('Location: /install.php');
    exit;
}

require_once __DIR__ . '/../config.php';

$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (\PDOException $e) {
    // In a real-world app, you'd log this error and show a generic message.
    // For this project, we can be more direct.
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
?>