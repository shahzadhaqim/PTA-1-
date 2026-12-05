<?php
require_once __DIR__ . '/../LOGIN_PAGE/auth_helpers.php';
requireRole('admin', '../LOGIN_PAGE/login.php');
include "db.php";



/* =========================================================
   AMBIL DATA ALUMNI
   ========================================================= */

$alumniData = [];

$sql = "SELECT
            id,
            user_id,
            full_name,
            ic,
            gender,
            birth_date,
            email,
            phone,
            graduation_year,
            program,
            state,
            district,
            address,
            employment_status,
            company,
            position,
            sector,
            work_location,
            work_year,
            further_study,
            institution,
            study_program,
            study_level,
            updated_at
        FROM alumni_info
        ORDER BY id DESC";


$result = $conn->query($sql);


if (!$result) {
    die("Database Error: " . $conn->error);
}


while ($row = $result->fetch_assoc()) {

    /* =====================================================
       TENTUKAN STATUS ALUMNI
       ===================================================== */

    $status = "Belum Dikemaskini";


    if (!empty($row["employment_status"])) {

        $employmentStatus = strtolower(
            trim($row["employment_status"])
        );


        if (
            $employmentStatus === "bekerja" ||
            $employmentStatus === "working" ||
            $employmentStatus === "bekerja sepenuh masa" ||
            $employmentStatus === "bekerja sendiri"
        ) {

            $status = "Bekerja";

        } elseif (in_array($employmentStatus, ["not-working", "tidak bekerja", "unemployed"], true)) {

            $status = "Belum Bekerja";

        } elseif (
            $employmentStatus === ""
        ) {

            $status = "Tidak Bekerja";
        }
    }


    /* =====================================================
       SEMAK STATUS PENGAJIAN
       ===================================================== */

    if (
        !empty($row["further_study"]) &&
        (
            strtolower(trim($row["further_study"])) === "ya" ||
            strtolower(trim($row["further_study"])) === "yes" ||
            strtolower(trim($row["further_study"])) === "sedang belajar"
        )
    ) {

        $status = "Pengajian";
    }


    /* =====================================================
       INITIAL
       ===================================================== */

    $words = preg_split(
        '/\s+/',
        trim($row["full_name"])
    );


    $initials = "";


    if (!empty($words[0])) {

        $initials .= strtoupper(
            substr($words[0], 0, 1)
        );
    }


    if (isset($words[1])) {

        $initials .= strtoupper(
            substr($words[1], 0, 1)
        );
    }


    /* =====================================================
       MASUKKAN KE ARRAY
       ===================================================== */

    $alumniData[] = [

        "id" => (int) $row["id"],

        "userId" => $row["user_id"],

        "name" => $row["full_name"],

        "initials" => $initials,

        "ic" => $row["ic"],

        "gender" => $row["gender"],

        "birthDate" => $row["birth_date"],

        "studentId" => $row["user_id"],

        "year" => $row["graduation_year"],

        "program" => $row["program"],

        "email" => $row["email"],

        "phone" => $row["phone"],

        "state" => $row["state"],

        "district" => $row["district"],

        "address" => $row["address"],

        "employmentStatus" => $row["employment_status"],

        "company" => $row["company"],

        "position" => $row["position"],

        "sector" => $row["sector"],

        "workLocation" => $row["work_location"],

        "workYear" => $row["work_year"],

        "furtherStudy" => $row["further_study"],

        "institution" => $row["institution"],

        "studyProgram" => $row["study_program"],

        "studyLevel" => $row["study_level"],

        "status" => $status,

        "updatedAt" => $row["updated_at"]
    ];
}


/* =========================================================
   STATISTIK
   ========================================================= */

$totalAlumni = count($alumniData);

$workingAlumni = 0;

$studyAlumni = 0;

$inactiveAlumni = 0;


foreach ($alumniData as $alumni) {

    if ($alumni["status"] === "Bekerja") {

        $workingAlumni++;

    } elseif ($alumni["status"] === "Pengajian") {

        $studyAlumni++;

    } else {

        $inactiveAlumni++;
    }
}


/* =========================================================
   DATA MENGIKUT TAHUN
   ========================================================= */

$yearlyData = [];


foreach ($alumniData as $alumni) {

    $year = trim($alumni["year"]);


    if ($year === "") {
        continue;
    }


    if (!isset($yearlyData[$year])) {

        $yearlyData[$year] = 0;
    }


    $yearlyData[$year]++;
}


ksort($yearlyData);


$yearlyChartData = [];


foreach ($yearlyData as $year => $total) {

    $yearlyChartData[] = [

        "year" => $year,

        "total" => $total
    ];
}


/* =========================================================
   STATUS DATA
   ========================================================= */

$statusChartData = [

    "Bekerja" => $workingAlumni,

    "Pengajian" => $studyAlumni,

    "Belum Dikemaskini" => $inactiveAlumni
];


/* =========================================================
   HANTAR DATA PHP KE JAVASCRIPT
   ========================================================= */

$alumniJSON = json_encode(
    $alumniData,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
);


$yearlyJSON = json_encode(
    $yearlyChartData,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
);


$statusJSON = json_encode(
    $statusChartData,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
);

?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sistem Pentadbiran Alumni</title>

    <link rel="stylesheet" href="styles.css?v=turquoise-1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../ui-motion.css?v=2">
</head>

<body>

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="brand">
            <div class="brand-logo">
                A
            </div>

            <div class="brand-text">
                <h2>Admin</h2>
                <span>Sistem Alumni Admin</span>
            </div>
        </div>

        <div class="menu-title">MENU UTAMA</div>

        <nav class="sidebar-menu">

            <button class="menu-item active" data-section="dashboard">
                <span class="icon">▦</span>
                <span>Papan Pemuka</span>
            </button>

            <button class="menu-item" data-section="alumni">
                <span class="icon">♙</span>
                <span>Alumni</span>
            </button>

            <button class="menu-item" data-section="career">
                <span class="icon">▣</span>
                <span>Kerjaya</span>
            </button>

            <button class="menu-item" data-section="education">
                <span class="icon">🎓</span>
                <span>Pengajian</span>
            </button>

            <div class="menu-title">KANDUNGAN</div>

            <!-- <button class="menu-item" data-section="announcement">
                <span class="icon">♢</span>
                <span>Pengumuman</span>
            </button>

            <button class="menu-item" data-section="activity">
                <span class="icon">◷</span>
                <span>Aktiviti</span>
            </button> -->

            <button class="menu-item" data-section="report">
                <span class="icon">▤</span>
                <span>Laporan</span>
            </button>

            <!-- <div class="menu-title">SYSTEM</div> -->

            <!-- <button class="menu-item" data-section="settings">
                <span class="icon">⚙</span>
                <span>Tetapan</span>
            </button> -->

        </nav>

        <a class="staff-account-link" href="../LOGIN_PAGE/register_staff.php">
            <span aria-hidden="true">＋</span><span>Daftar akaun staf</span>
        </a>

        <div class="sidebar-bottom">

            <div class="admin-card">
                <!-- <div class="avatar">AD</div> -->

                <!-- <div>
                    <strong>Admin</strong>
                    <span>Pentadbir</span>
                </div> -->

            </div>
            <form class="logout-form" action="logout.php" method="post">
                    <button class="logout-button" type="submit"><span class="logout-icon" aria-hidden="true">↪</span><span>Log Keluar</span></button>
                </form>

        </div>

    </aside>


    <!-- MAIN -->
    <main class="main">

        <!-- TOPBAR -->
        <header class="topbar">

            <button class="mobile-menu" id="mobileMenu">
                ☰
            </button>

            <div class="page-heading">
                <h1 id="pageTitle">Papan Pemuka</h1>
                <p id="pageSubtitle">
                    Selamat datang kembali, Admin.
                </p>
            </div>

            <div class="topbar-right">

                <button class="notification-btn" id="notificationBtn">
                    🔔
                    <span class="notification-dot"></span>
                </button>

                <!-- <div class="profile-mini">
                    <div class="avatar small">AD</div>

                    <div>
                        <strong>Admin</strong>
                        <span>Pentadbir</span>
                    </div>
                </div> -->

            </div>

        </header>


        <!-- CONTENT -->
        <div class="content">


            <!-- ================= DASHBOARD ================= -->

            <section class="section active" id="dashboard">

                <div class="welcome-banner">

                    <div>
                        <span class="welcome-label">PENGURUSAN ALUMNI</span>

                        <h2>
                            Selamat datang, Admin 
                        </h2>

                        <p>
                            Urus dan pantau maklumat alumni dengan lebih mudah.
                        </p>
                    </div>

                    <div class="welcome-icon">
                        🎓
                    </div>

                </div>
                <!-- STAT CARDS -->
                <div class="stats-grid">
                    <div class="stat-card"><div class="stat-icon blue">👥</div><div class="stat-info"><span>Jumlah Alumni</span><h3 id="totalAlumni">0</h3></div></div>
                    <div class="stat-card"><div class="stat-icon green">💼</div><div class="stat-info"><span>Alumni Bekerja</span><h3 id="workingAlumni">0</h3></div></div>
                    <div class="stat-card"><div class="stat-icon purple">🎓</div><div class="stat-info"><span>Sambung Pengajian</span><h3 id="studyAlumni">0</h3></div></div>
                    <div class="stat-card"><div class="stat-icon orange">⚠</div><div class="stat-info"><span>Belum Kemaskini</span><h3 id="inactiveAlumni">0</h3><small class="warning">Perlu tindakan</small></div></div>
                </div>

                <div class="dashboard-grid">
                    <div class="panel large">
                        <div class="panel-header"><div><h3>Statistik Alumni</h3><span>Jumlah alumni mengikut tahun</span></div>
                            <select id="chartFilter"><option value="5">5 Tahun</option><option value="10">10 Tahun</option></select>
                        </div>
                        <div class="chart-container"><canvas id="alumniChart"></canvas></div>
                    </div>
                    <div class="panel">
                        <div class="panel-header"><div><h3>Status Alumni</h3><span>Data terkini</span></div></div>
                        <div class="chart-container doughnut"><canvas id="statusChart"></canvas></div>
                    </div>
                </div>

                <!-- RECENT ALUMNI -->

                <div class="panel">

                    <div class="panel-header">

                        <div>
                            <h3>Alumni Terkini</h3>
                            <span>Alumni yang baru didaftarkan</span>
                        </div>

                        <button class="text-button" data-section="alumni">
                            Lihat Semua →
                        </button>

                    </div>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>Alumni</th>
                                    <th>Tahun</th>
                                    <th>Program</th>
                                    <th>Status</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>

                            <tbody id="recentAlumniTable"></tbody>

                        </table>

                    </div>

                </div>

            </section>


            <!-- ================= ALUMNI ================= -->

            <section class="section" id="alumni">

                <div class="section-header">

                    <div>
                        <h2>Pengurusan Alumni</h2>
                        <p>Urus semua maklumat alumni.</p>
                    </div>

                    <button class="primary-btn" id="addAlumniBtn">
                        + Tambah Alumni
                    </button>

                </div>


                <div class="panel">

                    <div class="filter-bar">

                        <div class="search-box">

                            <span>⌕</span>

                            <input
                                type="text"
                                id="searchAlumni"
                                placeholder="Cari nama alumni..."
                            >

                        </div>

                        <select id="yearFilter">
                            <option value="">Semua Tahun</option>
                            <option value="2026">2026</option>
                            <option value="2025">2025</option>
                            <option value="2024">2024</option>
                            <option value="2023">2023</option>
                            <option value="2022">2022</option>
                        </select>

                        <select id="statusFilter">
                            <option value="">Semua Status</option>
                            <option value="Bekerja">Bekerja</option>
                            <option value="Pengajian">Pengajian</option>
                            <option value="Belum Bekerja">Belum Bekerja</option>
                            <option value="Belum Dikemaskini">Belum Dikemaskini</option>
                        </select>

                    </div>


                    <div class="admin-record-grid" id="alumniGrid"></div>
                    <div class="admin-record-empty" id="alumniEmpty" hidden>Tiada data alumni.</div>

                    <div class="pagination" id="pagination"></div>

                </div>

            </section>


            <!-- ================= CAREER ================= -->

            <section class="section" id="career">

                <div class="section-header">

                    <div>
                        <h2>Maklumat Kerjaya</h2>
                        <p>Statistik pekerjaan alumni.</p>
                    </div>

                </div>

                <div class="stats-grid">
                    <div class="stat-card"><div class="stat-icon green">💼</div><div class="stat-info"><span>Bekerja</span><h3 id="careerWorking">0</h3></div></div>
                </div>

                <div class="panel">

                    <div class="panel-header">

                        <div>
                            <h3>Senarai Kerjaya Alumni</h3>
                            <span>Maklumat pekerjaan terkini</span>
                        </div>

                    </div>

                    <div class="admin-record-grid" id="careerGrid"></div>
                    <div class="admin-record-empty" id="careerEmpty" hidden>Tiada alumni berstatus bekerja.</div>
                    <table hidden><tbody id="careerTable"></tbody></table>

                </div>

            </section>


            <!-- ================= EDUCATION ================= -->

            <section class="section" id="education">

                <div class="section-header">

                    <div>
                        <h2>Sambung Pengajian</h2>
                        <p>Rekod pendidikan alumni.</p>
                    </div>

                </div>

                <div class="education-grid">
                    <div class="education-card"><span class="education-icon">🎓</span><h3 id="educationTotal">0</h3><p>Jumlah Sambung Pengajian</p></div>
                </div>

                <div class="panel">

                    <div class="panel-header">
                        <div>
                            <h3>Rekod Pengajian Alumni</h3>
                        </div>
                    </div>

                    <div class="admin-record-grid" id="educationRecordsGrid"></div>
                    <div class="admin-record-empty" id="educationEmpty" hidden>Tiada alumni berstatus pengajian.</div>
                    <table hidden><tbody id="educationTable"></tbody></table>

                </div>

            </section>


            <!-- ================= ANNOUNCEMENT ================= -->

            <!-- <section class="section" id="announcement">

                <div class="section-header">

                    <div>
                        <h2>Pengumuman</h2>
                        <p>Urus pengumuman kepada alumni.</p>
                    </div>

                    <button class="primary-btn" id="addAnnouncementBtn">
                        + Pengumuman Baru
                    </button>

                </div>


                <div class="announcement-grid" id="announcementGrid">

                    <div class="announcement-card">

                        <div class="announcement-top">
                            <span class="badge blue">PENTING</span>
                            <span>18 Ogos 2026</span>
                        </div>

                        <h3>Program Alumni Gathering 2026</h3>

                        <p>
                            Pendaftaran program Alumni Gathering 2026 kini dibuka.
                        </p>

                        <div class="announcement-actions">
                            <button>✏ Sunting</button>
                            <button>🗑 Padam</button>
                        </div>

                    </div>

                </div>

            </section> -->


            <!-- ================= ACTIVITY ================= -->

            <!-- <section class="section" id="activity">

                <div class="section-header">

                    <div>
                        <h2>Aktiviti Alumni</h2>
                        <p>Pengurusan program dan aktiviti alumni.</p>
                    </div>

                    <button class="primary-btn" id="addActivityBtn">
                        + Aktiviti Baru
                    </button>

                </div>


                <div class="activity-grid" id="activityGrid">

                    <div class="activity-card">

                        <div class="activity-date">
                            <strong>20</strong>
                            <span>SEP</span>
                        </div>

                        <div class="activity-content">

                            <span class="badge blue">REUNION</span>

                            <h3>Alumni Gathering 2026</h3>

                            <p>📍 Dewan Utama KV</p>
                            <p>👥 120 peserta</p>

                        </div>

                    </div>

                </div>

            </section> -->


            <!-- ================= REPORT ================= -->

            <section class="section" id="report">

                <div class="section-header">

                    <div>
                        <h2>Laporan</h2>
                        <p>Jana laporan sistem alumni.</p>
                    </div>

                </div>


                <div class="report-grid">

                    <div class="report-card">

                        <div class="report-icon">
                            👥
                        </div>

                        <h3>Laporan Alumni</h3>

                        <p>
                            Senarai lengkap semua alumni.
                        </p>

                        <button class="secondary-btn" onclick="generateReport('Alumni')">
                            Jana Laporan Word
                        </button>

                    </div>


                    <div class="report-card">

                        <div class="report-icon">
                            💼
                        </div>

                        <h3>Laporan Kerjaya</h3>

                        <p>
                            Statistik status pekerjaan alumni.
                        </p>

                        <button class="secondary-btn" onclick="generateReport('Kerjaya')">
                            Jana Laporan Word
                        </button>

                    </div>


                    <div class="report-card">

                        <div class="report-icon">
                            🎓
                        </div>

                        <h3>Laporan Pengajian</h3>

                        <p>
                            Rekod alumni yang sambung belajar.
                        </p>

                        <button class="secondary-btn" onclick="generateReport('Pengajian')">
                            Jana Laporan Word
                        </button>

                    </div>

                </div>

            </section>


            <!-- ================= SETTINGS ================= -->

            <!-- <section class="section" id="settings">

                <div class="section-header">

                    <div>
                        <h2>Tetapan</h2>
                        <p>Tetapan sistem pentadbir.</p>
                    </div>

                </div>


                <div class="settings-grid">

                    <div class="panel">

                        <h3>Maklumat Sistem</h3>

                        <div class="form-group">
                            <label>Nama Sistem</label>
                            <input type="text" value="Alumni Management System">
                        </div>

                        <div class="form-group">
                            <label>Nama Institusi</label>
                            <input type="text" value="Kolej Vokasional">
                        </div>

                        <div class="form-group">
                            <label>Emel Admin</label>
                            <input type="email" value="admin@alumni.edu.my">
                        </div>

                        <button class="primary-btn" id="saveSystemSettings">
                            Simpan Perubahan
                        </button>

                    </div>


                    <div class="panel">

                        <h3>Profil Admin</h3>

                        <div class="profile-setting">

                            <div class="avatar huge">
                                AD
                            </div>

                            <button class="secondary-btn">
                                Tukar Avatar
                            </button>

                        </div>

                        <div class="form-group">
                            <label>Nama</label>
                            <input type="text" value="Administrator">
                        </div>

                        <div class="form-group">
                            <label>Kata Laluan Baharu</label>
                            <input type="password" placeholder="Masukkan password baru">
                        </div>

                    </div>

                </div>

            </section> -->

        </div>

    </main>

</div>


<!-- ================= ALUMNI MODAL ================= -->

<div class="modal-overlay" id="alumniModal">

    <div class="modal">

        <div class="modal-header">

            <div>
                <h2 id="modalTitle">Maklumat Alumni</h2>
                <p>Maklumat lengkap alumni.</p>
            </div>

            <button class="close-modal" id="closeModal">
                ×
            </button>

        </div>


        <div class="admin-profile-details" id="adminProfileDetails" hidden></div>

        <form id="alumniForm">

            <div class="form-grid">

                <div class="form-group">
                    <label>Nama Penuh</label>
                    <input type="text" id="formName" required>
                </div>

                <div class="form-group">
                    <label>No. IC</label>
                    <input type="text" id="formId" required>
                </div>

                <div class="form-group">
                    <label>Tahun Tamat</label>

                    <select id="formYear">
                        <option>2025</option>
                    </select>

                </div>

                <div class="form-group">
                    <label>Program</label>

                    <select id="formProgram">
                        <option>Teknologi Maklumat</option>
                    </select>

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="secondary-btn"
                    id="cancelModal"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="primary-btn"
                >
                    Simpan Alumni
                </button>

            </div>

        </form>

    </div>

</div>


<!-- NOTIFICATION -->

<div class="notification-panel" id="notificationPanel">

    <div class="notification-header">
        <strong>Pemberitahuan</strong>
        <button id="closeNotification">×</button>
    </div>

    <div class="notification-item">
        <span>👤</span>

        <div>
            <strong>Alumni baru</strong>
            <p>Ahmad baru sahaja didaftarkan.</p>
            <small>5 minit lalu</small>
        </div>
    </div>

</div>


<script>

    /*
     * Data daripada MySQL.
     * JavaScript boleh gunakan data tok.
     */

    window.PHP_ALUMNI_DATA = <?= $alumniJSON ?: '[]' ?>;

    window.PHP_YEARLY_DATA = <?= $yearlyJSON ?: '[]' ?>;

    window.PHP_STATUS_DATA = <?= $statusJSON ?: '{}' ?>;

</script>

<script src="script.js?v=admin-word-report-2"></script>
    <script src="../ui-motion-reveal.js?v=2" defer></script>
</body>
</html>
