<?php
function ensureAuthColumns(mysqli $conn): void
{
    $columns = [];
    $result = $conn->query("SHOW COLUMNS FROM users");
    if ($result) {
        while ($column = $result->fetch_assoc()) $columns[$column['Field']] = true;
    }

    if (!isset($columns['password_hash'])) {
        $conn->query("ALTER TABLE users ADD password_hash VARCHAR(255) NULL");
    }
    if (!isset($columns['role'])) {
        $conn->query("ALTER TABLE users ADD role ENUM('alumni','pensyarah','admin') NOT NULL DEFAULT 'alumni'");
    }

    $conn->query("CREATE TABLE IF NOT EXISTS staff_accounts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        no_ic VARCHAR(20) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('admin','pensyarah') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function icPassword(string $ic): string
{
    $digits = preg_replace('/\D+/', '', $ic);
    return strlen($digits) >= 4 ? substr($digits, -4) : '';
}

function requireRole(string $role, string $loginPath): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (($_SESSION['user_role'] ?? '') !== $role) {
        header('Location: ' . $loginPath . '?role=' . rawurlencode($role));
        exit();
    }
}
