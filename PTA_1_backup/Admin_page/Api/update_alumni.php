<?php

header("Content-Type: application/json");
require_once __DIR__ . '/../../LOGIN_PAGE/auth_helpers.php';
requireRole('admin', '../../LOGIN_PAGE/login.php');
include "../db.php";
ensureAuthColumns($conn);

$data = json_decode(file_get_contents("php://input"), true);

$userId = (int) ($data["id"] ?? 0);
$name = trim($data["name"] ?? "");
$noIc = trim($data["studentId"] ?? "");
$year = trim($data["year"] ?? "");
$program = trim($data["program"] ?? "");
$email = trim($data["email"] ?? "");
$phone = trim($data["phone"] ?? "");
$status = trim($data["status"] ?? "Belum Dikemaskini");

if ($userId <= 0 || $name === "" || $noIc === "" || icPassword($noIc) === "") {
    echo json_encode(["success" => false, "message" => "Data tidak lengkap."]);
    exit();
}

$roleCheck = $conn->prepare("SELECT role FROM users WHERE id = ?");
$roleCheck->bind_param("i", $userId);
$roleCheck->execute();
$accountRole = $roleCheck->get_result()->fetch_assoc()['role'] ?? '';
$roleCheck->close();
if ($accountRole !== 'alumni') {
    echo json_encode(["success" => false, "message" => "Akaun ini bukan akaun alumni."]);
    exit();
}

$employmentStatus = ($status === "Bekerja") ? "Bekerja" : (($status === "Belum Bekerja") ? "not-working" : "");
$furtherStudy = ($status === "Pengajian") ? "Ya" : "";

$conn->begin_transaction();

try {

    // 1. Kemaskini table users
    $passwordHash = password_hash(icPassword($noIc), PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, no_ic = ?, password_hash = ? WHERE id = ? AND role = 'alumni'");
    $stmt->bind_param("ssssi", $name, $email, $noIc, $passwordHash, $userId);
    $stmt->execute();
    $stmt->close();

    // 2. Semak jika alumni_info dah wujud untuk user ni
    $check = $conn->prepare("SELECT id FROM alumni_info WHERE user_id = ?");
    $check->bind_param("i", $userId);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;
    $check->close();

    if ($exists) {

        $stmt2 = $conn->prepare(
            "UPDATE alumni_info SET
                full_name=?, ic=?, graduation_year=?, program=?, email=?, phone=?, employment_status=?, further_study=?
             WHERE user_id=?"
        );

        $stmt2->bind_param(
            "ssssssssi",
            $name, $noIc, $year, $program, $email, $phone, $employmentStatus, $furtherStudy, $userId
        );

    } else {

        $stmt2 = $conn->prepare(
            "INSERT INTO alumni_info
                (user_id, full_name, ic, graduation_year, program, email, phone, employment_status, further_study)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt2->bind_param(
            "issssssss",
            $userId, $name, $noIc, $year, $program, $email, $phone, $employmentStatus, $furtherStudy
        );

    }

    $stmt2->execute();
    $stmt2->close();

    $conn->commit();

    echo json_encode(["success" => true]);

} catch (Exception $e) {

    $conn->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);

}

$conn->close();

?>
