<?php
require_once 'db.php';
require_once 'auth_helpers.php';
ensureAuthColumns($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$noIc = trim($_POST['no_ic'] ?? '');

if ($name === '' || $noIc === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || icPassword($noIc) === '') {
    header('Location: error.php?msg=' . rawurlencode('Sila masukkan nama, email yang sah dan nombor kad pengenalan.'));
    exit();
}

try {
    $passwordHash = password_hash(icPassword($noIc), PASSWORD_DEFAULT);
    $role = 'alumni';
    $stmt = $conn->prepare('INSERT INTO users (name, email, no_ic, password_hash, role) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('sssss', $name, $email, $noIc, $passwordHash, $role);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    header('Location: login.php');
    exit();
} catch (mysqli_sql_exception $exception) {
    $message = 'Pendaftaran tidak berjaya. Sila cuba lagi.';
    if ((int)$exception->getCode() === 1062) {
        $message = stripos($exception->getMessage(), 'email') !== false
            ? 'Email ini sudah digunakan. Sila log masuk atau gunakan email lain.'
            : 'Nombor kad pengenalan ini sudah didaftarkan. Sila log masuk atau semak maklumat anda.';
    }
    $conn->close();
    header('Location: error.php?msg=' . rawurlencode($message));
    exit();
}
?>
