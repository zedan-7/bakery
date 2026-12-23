<?php
// Database connection settings for XAMPP (Layer 4: Data Store).
$host = "localhost";
$dbname = 'bakery_db';
$username = "root";
$password = "";
$appDebug = true; // Set false for production/public demos.

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $error) {
    http_response_code(500);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode([
        "success" => false,
        "message" => $appDebug
            ? "Database connection failed: " . $error->getMessage()
            : "Database connection failed.",
        "check" => "Start MySQL in XAMPP, import database.sql in phpMyAdmin, and verify config.php."
    ]);
    exit;
}
