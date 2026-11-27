<?php
date_default_timezone_set('America/Sao_Paulo');

$dbHost = '127.0.0.1';
$dbName = 'shopping_brincadeira';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Erro ao conectar ao MySQL: ' . htmlspecialchars($e->getMessage()));
}
