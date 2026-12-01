<?php

$conn = mysqli_connect("localhost", "root", "", "borrowbox");

if (!$conn) {
    die("Database connection failed.");
}

mysqli_set_charset($conn, "utf8mb4");

try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=borrowbox;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log("BorrowBox database connection failed: " . $exception->getMessage());
    die("Database connection failed.");
}
