<?php
// One shared PDO connection for the application.
$host = 'localhost';
$dbname = 'bloodlink';
$username = 'root';
$password = ''; // XAMPP default. Change this if your MySQL password is different.

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    exit('Database connection failed. Check config/database.php and make sure MySQL is running and database.sql is imported. Details: ' .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
