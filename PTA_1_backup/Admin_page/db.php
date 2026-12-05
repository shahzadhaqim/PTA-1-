<?php

// Sambungan database - sama konvensyen dengan db.php Login_page/Alumni_page
$host = "localhost";
$user = "root";
$password = "";
$database = "pta";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die(json_encode([
        "success" => false,
        "message" => "Database connection failed: " . $conn->connect_error
    ]));
}

$conn->set_charset("utf8mb4");

// Sambungan PDO (diperlukan oleh add_alumni.php, get_alumni.php, update_alumni.php)
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$database;charset=utf8mb4",
        $user,
        $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die(json_encode([
        "success" => false,
        "message" => "Database connection failed (PDO): " . $e->getMessage()
    ]));
}

?>