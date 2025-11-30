<?php
// ✅ Set timezone
date_default_timezone_set("Asia/Karachi");

// ✅ Database configuration
$DB_HOST = "localhost";
$DB_NAME = "todo_app";   // Make sure this matches your actual database name
$DB_USER = "root";
$DB_PASS = "";

// ✅ Create PDO connection
try {
    $dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // ✅ Set MySQL timezone
    $pdo->exec("SET time_zone = '+05:00'");

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
