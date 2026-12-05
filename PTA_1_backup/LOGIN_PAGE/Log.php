<?php

session_start();

include "db.php";
require_once 'auth_helpers.php';
ensureAuthColumns($conn);

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $identifier = trim($_POST['identifier'] ?? '');
    $submittedPassword = trim($_POST['password'] ?? '');
    $role = $_POST['role'] ?? 'alumni';
    if (!in_array($role, ['alumni', 'pensyarah', 'admin'], true) || !preg_match('/^\d{4}$/', $submittedPassword)) {
        $safeRole = in_array($role, ['alumni', 'pensyarah', 'admin'], true) ? $role : 'alumni';
        header('Location: login.php?error=invalid&role=' . rawurlencode($safeRole));
        exit();
    }

    $accountTable = $role === 'alumni' ? 'users' : 'staff_accounts';
    $sql = "SELECT * FROM {$accountTable}
            WHERE (email = ? OR no_ic = ? OR CAST(id AS CHAR) = ?) AND role = ?
            LIMIT 2";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $identifier, $identifier, $identifier, $role);

    $stmt->execute();

    $result = $stmt->get_result();

    if ($identifier !== '' && $result->num_rows === 1) {

        // Ambil rekod pengguna sebenar
        $user = $result->fetch_assoc();

        // Akaun lama menerima password lalai 4 digit IC pada log masuk pertama.
        if (empty($user['password_hash'])) {
            $initialPassword = icPassword($user['no_ic']);
            if ($initialPassword === '' || !hash_equals($initialPassword, $submittedPassword)) {
                header('Location: login.php?error=invalid&role=' . rawurlencode($role));
                exit();
            }
            $user['password_hash'] = password_hash($initialPassword, PASSWORD_DEFAULT);
            $saveHash = $conn->prepare("UPDATE {$accountTable} SET password_hash = ? WHERE id = ? AND (password_hash IS NULL OR password_hash = '')");
            $hashToSave = $user['password_hash'];
            $userIdToSave = (int)$user['id'];
            $saveHash->bind_param('si', $hashToSave, $userIdToSave);
            $saveHash->execute();
            $saveHash->close();
        }
        if (!password_verify($submittedPassword, $user['password_hash'])) {
            header('Location: login.php?error=invalid&role=' . rawurlencode($role));
            exit();
        }

        session_regenerate_id(true);
        // Simpan ID pengguna SEBENAR ke dalam sesi
        // (sebelum ni tak disimpan langsung - itu punca semua orang jadi user1)
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];

        $destinations = ['alumni' => '../alumni_page/alumni.php', 'pensyarah' => '../Pensyarah_page/dashboard.php', 'admin' => '../Admin_page/Admin.php'];
        header('Location: ' . $destinations[$user['role']]);
        exit();

    } else {

        header('Location: login.php?error=invalid&role=' . rawurlencode($role));
        exit();

    }

    $stmt->close();
    $conn->close();
}

?>
