<?php
declare(strict_types=1);

// Mêmes paramètres que l'API : une seule configuration, dans config.php
$config = require __DIR__ . '/config.php';
$host = $config['host'];
$port = $config['port'];
$db   = $config['database'];
$user = $config['user'];
$pass = $config['password'];
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    die('Erreur de connexion à la base de données.' . ($config['debug'] ? ' ' . $e->getMessage() : ''));
}