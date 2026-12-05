<?php

header("Content-Type: application/json");
require_once __DIR__ . '/../../LOGIN_PAGE/auth_helpers.php';
requireRole('admin', '../../LOGIN_PAGE/login.php');
include "../db.php";

$stats = [
    "total" => 0,
    "working" => 0,
    "study" => 0,
    "inactive" => 0
];

$sql = "SELECT u.id, a.employment_status, a.further_study
        FROM users u
        LEFT JOIN alumni_info a ON a.user_id = u.id
        WHERE u.role = 'alumni'";

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {

    $stats["total"]++;

    $employmentStatus = strtolower(trim($row["employment_status"] ?? ""));
    $furtherStudy = strtolower(trim($row["further_study"] ?? ""));

    if ($furtherStudy === "ya" || $furtherStudy === "yes") {

        $stats["study"]++;

    } elseif ($employmentStatus === "bekerja" || $employmentStatus === "working") {

        $stats["working"]++;

    } else {

        $stats["inactive"]++;

    }
}

// Trend ikut tahun graduasi (dari alumni_info sahaja, sebab users tak simpan tahun)
$yearlyResult = $conn->query(
    "SELECT graduation_year, COUNT(*) as total
     FROM alumni_info
     WHERE graduation_year IS NOT NULL AND graduation_year != ''
     GROUP BY graduation_year
     ORDER BY graduation_year ASC"
);

$yearly = [];

while ($row = $yearlyResult->fetch_assoc()) {
    $yearly[] = [
        "year" => $row["graduation_year"],
        "total" => (int) $row["total"]
    ];
}

echo json_encode(["success" => true, "stats" => $stats, "yearly" => $yearly]);

$conn->close();

?>
