<?php
require_once __DIR__ . '/../LOGIN_PAGE/auth_helpers.php';
requireRole('alumni', '../LOGIN_PAGE/login.php');
include "../db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    $stmt = $conn->prepare("INSERT INTO alumni_info
        (full_name, ic, gender, birth_date, email, phone, graduation_year, program,
        state, district, address, employment_status, company, position, sector,
        work_location, work_year, further_study, institution, study_program, study_level)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

    $stmt->bind_param(
        "sssssssssssssssssssss",
        $data["fullName"], $data["ic"], $data["gender"], $data["birthDate"],
        $data["email"], $data["phone"], $data["graduationYear"], $data["program"],
        $data["state"], $data["district"], $data["address"],
        $data["employment"], $data["company"], $data["position"], $data["sector"],
        $data["workLocation"], $data["workYear"],
        $data["study"], $data["institution"], $data["studyProgram"], $data["studyLevel"]
    );

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }

    $stmt->close();
    $conn->close();
}

?>
