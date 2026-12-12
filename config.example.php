<?php
// Copy to config.php and fill in your database credentials.
// Keep config.php outside public web root where possible.
declare(strict_types=1);
$pdo = new PDO(
    'mysql:host=localhost;dbname=YOUR_DATABASE;charset=utf8mb4',
    'YOUR_DB_USER',
    'YOUR_DB_PASSWORD',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
