<?php
require_once __DIR__ . '/../LOGIN_PAGE/auth_helpers.php';
requireRole('pensyarah', '../LOGIN_PAGE/login.php');
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

$adminDb = __DIR__ . "/../Admin_page/db.php";
$localDb = __DIR__ . "/../db.php";
require_once file_exists($adminDb) ? $adminDb : $localDb;

foreach (["ojt_image_paths", "study_image_paths", "work_image_paths"] as $imageColumnName) {
    $columnResult = $conn->query("SHOW COLUMNS FROM alumni_info LIKE '" . $conn->real_escape_string($imageColumnName) . "'");
    if ($columnResult && $columnResult->num_rows === 0) {
        $conn->query("ALTER TABLE alumni_info ADD " . $imageColumnName . " TEXT NULL");
    }
}

try {
    // Gunakan jadual dan medan alumni_info yang sama dengan Admin.php.
    $sql = "SELECT
                id,
                full_name,
                email,
                graduation_year,
                program,
                state,
                district,
                employment_status,
                company,
                position,
                sector,
                work_location,
                further_study,
                institution,
                study_program,
                study_level,
                ojt_location,
                ojt_experience,
                ojt_image_path,
                ojt_image_paths,
                study_image_paths,
                work_image_paths,
                ojt_video_path,
                ojt_media_path
            FROM alumni_info
            WHERE full_name IS NOT NULL AND TRIM(full_name) <> ''
              AND ic IS NOT NULL AND TRIM(ic) <> ''
              AND gender IS NOT NULL AND TRIM(gender) <> ''
              AND program IS NOT NULL AND TRIM(program) <> ''
              AND state IS NOT NULL AND TRIM(state) <> ''
              AND district IS NOT NULL AND TRIM(district) <> ''
            ORDER BY id DESC";

    $result = $conn->query($sql);
    if (!$result) {
        throw new Exception($conn->error);
    }

    $alumni = [];
    while ($row = $result->fetch_assoc()) {
        $legacyPath = $row["ojt_media_path"];
        $imagePaths = json_decode((string) ($row["ojt_image_paths"] ?? ""), true);
        if (!is_array($imagePaths)) $imagePaths = !empty($row["ojt_image_path"]) ? [$row["ojt_image_path"]] : [];
        $studyImagePaths = json_decode((string) ($row["study_image_paths"] ?? ""), true);
        if (!is_array($studyImagePaths)) $studyImagePaths = [];
        $workImagePaths = json_decode((string) ($row["work_image_paths"] ?? ""), true);
        if (!is_array($workImagePaths)) $workImagePaths = [];
        $videoPath = $row["ojt_video_path"];
        if ($legacyPath && !$imagePaths && !$videoPath) {
            $extension = strtolower(pathinfo($legacyPath, PATHINFO_EXTENSION));
            if (in_array($extension, ["jpg", "jpeg", "png", "webp"], true)) $imagePaths = [$legacyPath];
            elseif (in_array($extension, ["mp4", "webm", "mov"], true)) $videoPath = $legacyPath;
        }
        $alumni[] = [
            "id" => (int) $row["id"],
            "name" => $row["full_name"],
            "email" => $row["email"],
            "program" => $row["program"],
            "year" => $row["graduation_year"],
            "state" => $row["state"],
            "district" => $row["district"],
            "employmentStatus" => $row["employment_status"],
            "company" => $row["company"],
            "position" => $row["position"],
            "sector" => $row["sector"],
            "workLocation" => $row["work_location"],
            "furtherStudy" => $row["further_study"],
            "institution" => $row["institution"],
            "studyProgram" => $row["study_program"],
            "studyLevel" => $row["study_level"],
            "ojtLocation" => $row["ojt_location"],
            "ojtExperience" => $row["ojt_experience"],
            "ojtImagePath" => $imagePaths[0] ?? "",
            "ojtImagePaths" => $imagePaths,
            "studyImagePaths" => $studyImagePaths,
            "workImagePaths" => $workImagePaths,
            "ojtVideoPath" => $videoPath,
            "ojtMediaPath" => $legacyPath
        ];
    }

    echo json_encode(["success" => true, "data" => $alumni], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Tidak dapat memuatkan data alumni. Semak sambungan database dan struktur jadual alumni_info."
    ], JSON_UNESCAPED_UNICODE);
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}

?>
