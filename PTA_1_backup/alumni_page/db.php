<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "pta";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Sambungan Pangkalan Data Gagal: " . $conn->connect_error);
}

// Set charset ke utf8mb4 untuk elak isu sokongan aksara khas
$conn->set_charset("utf8mb4");
?>