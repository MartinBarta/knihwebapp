<?php

declare(strict_types=1);

/*
 * Dočasná testovací stránka: ověří, že běží PHP a funguje připojení k databázi.
 * V dalších krocích ji nahradí front controller aplikace.
 */

$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=utf8mb4',
    getenv('DB_HOST') ?: 'localhost',
    getenv('DB_NAME') ?: 'knihovna'
);

try {
    $pdo = new PDO($dsn, getenv('DB_USER') ?: '', getenv('DB_PASSWORD') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $dbStatus = 'Připojeno – MariaDB ' . $pdo->query('SELECT VERSION()')->fetchColumn();
    $dbOk = true;
} catch (PDOException $e) {
    $dbStatus = 'Chyba připojení: ' . $e->getMessage();
    $dbOk = false;
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Knihovna – kontrola prostředí</title>
</head>
<body>
    <h1>Knihovna – kontrola prostředí</h1>
    <ul>
        <li>PHP: <?= htmlspecialchars(PHP_VERSION) ?></li>
        <li>Databáze: <?= $dbOk ? '✅' : '❌' ?> <?= htmlspecialchars($dbStatus) ?></li>
    </ul>
</body>
</html>
