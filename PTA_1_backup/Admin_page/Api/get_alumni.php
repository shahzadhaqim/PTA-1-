<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../LOGIN_PAGE/auth_helpers.php';
requireRole('admin', '../../LOGIN_PAGE/login.php');
require_once "../db.php";

foreach (["ojt_image_paths", "study_image_paths", "work_image_paths"] as $imageColumnName) {
    $columnResult = $conn->query("SHOW COLUMNS FROM alumni_info LIKE '" . $conn->real_escape_string($imageColumnName) . "'");
    if ($columnResult && $columnResult->num_rows === 0) {
        $conn->query("ALTER TABLE alumni_info ADD " . $imageColumnName . " TEXT NULL");
    }
}

try {

    // LEFT JOIN: papar SEMUA user yang register, walaupun belum isi borang alumni
    $sql = "SELECT
                u.id AS user_id,
                u.name AS user_name,
                u.email AS user_email,
                u.no_ic,
                a.id AS alumni_id,
                a.full_name,
                a.ic,
                a.graduation_year,
                a.program,
                a.email,
                a.phone,
                a.state,
                a.district,
                a.employment_status,
                a.further_study,
                a.institution,
                a.study_program,
                a.company,
                a.position,
                a.sector,
                a.work_location,
                a.study_level,
                a.ojt_location,
                a.ojt_experience,
                a.ojt_image_path,
                a.ojt_image_paths,
                a.study_image_paths,
                a.work_image_paths,
                a.ojt_video_path,
                a.ojt_media_path
            FROM users u
            LEFT JOIN alumni_info a ON a.user_id = u.id
            WHERE u.role = 'alumni'
            ORDER BY u.id DESC";

    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception($conn->error);
    }

    $alumni = [];

    while ($row = $result->fetch_assoc()) {

        $ojtImagePaths = json_decode((string) ($row["ojt_image_paths"] ?? ""), true);
        if (!is_array($ojtImagePaths)) $ojtImagePaths = [];
        if (!$ojtImagePaths && !empty($row["ojt_image_path"])) $ojtImagePaths = [$row["ojt_image_path"]];

        $studyImagePaths = json_decode((string) ($row["study_image_paths"] ?? ""), true);
        if (!is_array($studyImagePaths)) $studyImagePaths = [];

        $workImagePaths = json_decode((string) ($row["work_image_paths"] ?? ""), true);
        if (!is_array($workImagePaths)) $workImagePaths = [];

        $legacyMediaPath = $row["ojt_media_path"] ?? "";
        if (!$ojtImagePaths && $legacyMediaPath && in_array(strtolower(pathinfo($legacyMediaPath, PATHINFO_EXTENSION)), ["jpg", "jpeg", "png", "webp"], true)) {
            $ojtImagePaths = [$legacyMediaPath];
        }

        // Tentukan status
        $status = "Belum Dikemaskini";

        $employmentStatus = strtolower(trim($row["employment_status"] ?? ""));
        $furtherStudy = strtolower(trim($row["further_study"] ?? ""));

        if ($employmentStatus === "bekerja" || $employmentStatus === "working") {
            $status = "Bekerja";
        } elseif (in_array($employmentStatus, ["not-working", "tidak bekerja", "unemployed"], true)) {
            $status = "Belum Bekerja";
        }

        if ($furtherStudy === "ya" || $furtherStudy === "yes") {
            $status = "Pengajian";
        }

        // Guna nama dari alumni_info kalau ada, kalau tak guna nama dari users
        $displayName = !empty($row["full_name"]) ? $row["full_name"] : $row["user_name"];

        $words = explode(" ", trim($displayName));
        $initials = strtoupper(
            substr($words[0], 0, 1) .
            (isset($words[1]) ? substr($words[1], 0, 1) : "")
        );

        $alumni[] = [
            "id" => (int) $row["user_id"],
            "name" => $displayName,
            "initials" => $initials,
            "studentId" => $row["no_ic"],
            "year" => $row["graduation_year"] ?: "-",
            "program" => $row["program"] ?: "-",
            "email" => $row["email"] ?: $row["user_email"],
            "phone" => $row["phone"] ?: "-",
            "status" => $status,
            "state" => $row["state"] ?? "",
            "district" => $row["district"] ?? "",
            "company" => $row["company"] ?? "",
            "position" => $row["position"] ?? "",
            "sector" => $row["sector"] ?? "",
            "workLocation" => $row["work_location"] ?? "",
            "institution" => $row["institution"] ?? "",
            "studyProgram" => $row["study_program"] ?? "",
            "studyLevel" => $row["study_level"] ?? "",
            "ojtLocation" => $row["ojt_location"] ?? "",
            "ojtExperience" => $row["ojt_experience"] ?? "",
            "ojtImagePaths" => array_slice($ojtImagePaths, 0, 5),
            "studyImagePaths" => array_slice($studyImagePaths, 0, 5),
            "workImagePaths" => array_slice($workImagePaths, 0, 5),
            "ojtVideoPath" => $row["ojt_video_path"] ?? "",
            "ojtMediaPath" => $legacyMediaPath
        ];
    }

    echo json_encode(["success" => true, "data" => $alumni]);

} catch (Exception $e) {

    echo json_encode(["success" => false, "message" => $e->getMessage()]);

}

$conn->close();

?>
