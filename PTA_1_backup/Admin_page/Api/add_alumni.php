<?php

header("Content-Type: application/json");
require_once __DIR__ . '/../../LOGIN_PAGE/auth_helpers.php';
requireRole('admin', '../../LOGIN_PAGE/login.php');
include "../db.php";
ensureAuthColumns($conn);

// PENTING: script.js hantar JSON, bukan form-data -
// $_POST akan sentiasa kosong untuk JSON body, kena baca php://input
$data = json_decode(file_get_contents("php://input"), true);

$name = trim($data["name"] ?? "");
$noIc = trim($data["studentId"] ?? "");
$year = trim($data["year"] ?? "");
$program = trim($data["program"] ?? "");
$email = trim($data["email"] ?? "");
$phone = trim($data["phone"] ?? "");
$status = trim($data["status"] ?? "Belum Dikemaskini");

if ($name === "" || $noIc === "" || icPassword($noIc) === "") {
    echo json_encode(["success" => false, "message" => "Sila lengkapkan Nama dan No. IC."]);
    exit();
}

$conn->begin_transaction();

try {

    // 1. Cipta akaun pengguna baru dalam table users
    $passwordHash = password_hash(icPassword($noIc), PASSWORD_DEFAULT);
    $role = 'alumni';
    $stmt = $conn->prepare("INSERT INTO users (name, email, no_ic, password_hash, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $name, $email, $noIc, $passwordHash, $role);
    $stmt->execute();

    $userId = $stmt->insert_id;
    $stmt->close();

    // 2. Cipta rekod alumni_info berkaitan
    $employmentStatus = ($status === "Bekerja") ? "Bekerja" : (($status === "Belum Bekerja") ? "not-working" : "");
    $furtherStudy = ($status === "Pengajian") ? "Ya" : "";

    $stmt2 = $conn->prepare(
        "INSERT INTO alumni_info
            (user_id, full_name, ic, graduation_year, program, email, phone, employment_status, further_study)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $stmt2->bind_param(
        "issssssss",
        $userId, $name, $noIc, $year, $program, $email, $phone, $employmentStatus, $furtherStudy
    );

    $stmt2->execute();
    $stmt2->close();

    $conn->commit();

    echo json_encode(["success" => true, "id" => $userId]);

} catch (Exception $e) {

    $conn->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);

}

$conn->close();

?>
