<?php

header("Content-Type: application/json");
require_once __DIR__ . '/../../LOGIN_PAGE/auth_helpers.php';
requireRole('admin', '../../LOGIN_PAGE/login.php');
include "../db.php";

$data = json_decode(file_get_contents("php://input"), true);
$userId = (int) ($data["id"] ?? 0);

if ($userId <= 0) {
    echo json_encode(["success" => false, "message" => "ID tidak sah."]);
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

$conn->begin_transaction();

try {

    // Padam rekod alumni_info dahulu (data kerjaya/pengajian)
    $stmt1 = $conn->prepare("DELETE FROM alumni_info WHERE user_id = ?");
    $stmt1->bind_param("i", $userId);
    $stmt1->execute();
    $stmt1->close();

    // Padam akaun user (supaya betul-betul hilang, bukan tinggal dalam admin je)
    $stmt2 = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'alumni'");
    $stmt2->bind_param("i", $userId);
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
