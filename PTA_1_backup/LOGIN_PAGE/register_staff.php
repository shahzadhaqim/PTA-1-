<?php
session_start();
require_once 'db.php';
require_once 'auth_helpers.php';
ensureAuthColumns($conn);

$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocalRequest = in_array($remoteAddress, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
$adminCountResult = $conn->query("SELECT COUNT(*) AS total FROM staff_accounts WHERE role = 'admin'");
$adminCount = $adminCountResult ? (int)$adminCountResult->fetch_assoc()['total'] : -1;
$hasAdmin = $adminCount > 0;
$isAdminSession = !empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'admin';
$isFirstAdminSetup = $adminCount === 0 && $isLocalRequest;

if ($hasAdmin && !$isAdminSession) {
    header('Location: login.php?role=admin');
    exit();
}

$message = ($_GET['created'] ?? '') === '1' ? 'Akaun staf berjaya didaftarkan.' : '';
$messageType = $message !== '' ? 'success' : 'error';

if (!$hasAdmin && !$isFirstAdminSetup) {
    $message = 'Admin pertama perlu didaftarkan melalui komputer pelayan (localhost).';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $ic = trim($_POST['no_ic'] ?? '');
    $role = $_POST['role'] ?? '';

    $validRole = $hasAdmin
        ? in_array($role, ['admin', 'pensyarah'], true)
        : ($isFirstAdminSetup && $role === 'admin');

    if (!$hasAdmin && !$isFirstAdminSetup) {
        $message = 'Pendaftaran Admin pertama hanya boleh dibuat melalui localhost.';
    } elseif ($hasAdmin && !$isAdminSession) {
        header('Location: login.php?role=admin');
        exit();
    } elseif (!$validRole || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || icPassword($ic) === '') {
        $message = 'Semak jenis akaun, nama, emel dan nombor IC. IC mesti mempunyai sekurang-kurangnya empat digit.';
    } else {
        try {
            $passwordHash = password_hash(icPassword($ic), PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO staff_accounts (name, email, no_ic, password_hash, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('sssss', $name, $email, $ic, $passwordHash, $role);
            $stmt->execute();
            $stmt->close();

            if (!$hasAdmin) {
                header('Location: login.php?role=admin');
                exit();
            }
            header('Location: register_staff.php?created=1');
            exit();
        } catch (Throwable $exception) {
            if ((int)$exception->getCode() === 1062) {
                $message = 'Emel atau nombor IC ini sudah digunakan oleh akaun lain.';
            } else {
                error_log('Staff account registration failed: ' . $exception->getMessage());
                $message = 'Akaun tidak dapat didaftarkan. Semak sambungan pangkalan data dan cuba semula.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar akaun staf | Sistem Maklumat Alumni</title>
    <link rel="stylesheet" href="style.css?v=turquoise-1">
</head>
<body class="staff-register-page">
    <main class="staff-register-card">
        <form method="post" autocomplete="off">
            <span class="staff-register-kicker">SISTEM MAKLUMAT ALUMNI</span>
            <h1><?= $hasAdmin ? 'Daftar akaun staf' : 'Daftar Admin pertama' ?></h1>
            <p>Kata laluan awal ialah empat digit terakhir nombor IC.</p>
            <?php if ($hasAdmin): ?>
                <label class="staff-field-label" for="staff-role">Jenis akaun</label>
                <select id="staff-role" name="role" required><option value="">Pilih jenis akaun</option><option value="pensyarah">Pensyarah</option><option value="admin">Admin</option></select>
            <?php else: ?>
                <input type="hidden" name="role" value="admin">
                <span class="bootstrap-note">Pendaftaran awal dibuka pada komputer pelayan sahaja.</span>
            <?php endif; ?>
            <label class="staff-field-label" for="staff-name">Nama penuh</label>
            <input id="staff-name" type="text" name="name" placeholder="Nama seperti dalam IC" required>
            <label class="staff-field-label" for="staff-email">Emel</label>
            <input id="staff-email" type="email" name="email" placeholder="nama@emel.com" required>
            <label class="staff-field-label" for="staff-ic">Nombor IC</label>
            <input id="staff-ic" type="text" name="no_ic" inputmode="numeric" placeholder="XXXXXX-XX-XXXX" required>
            <?php if ($message !== ''): ?><p class="staff-register-message <?= $messageType ?>" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if ($hasAdmin || $isFirstAdminSetup): ?><button type="submit"><?= $hasAdmin ? 'Daftar akaun staf' : 'Daftar Admin pertama' ?></button><?php endif; ?>
            <a href="<?= $hasAdmin ? '../Admin_page/Admin.php' : 'login.php' ?>"><?= $hasAdmin ? 'Kembali ke Admin' : 'Kembali ke log masuk' ?></a>
        </form>
    </main>
</body>
</html>
