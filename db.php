<?php
declare(strict_types=1);

$host = '127.0.0.1';
$db   = 'itp206_db';
$user = 'root';
$pass = ''; // Default for Laragon/XAMPP; update if you set a MySQL password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'error' => 'Database connection failed.',
        'details' => $e->getMessage(),
    ]);
    exit;
}
