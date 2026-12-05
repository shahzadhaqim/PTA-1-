<?php
session_start();
require_once 'db.php';

$imageColumn = $conn->query("SHOW COLUMNS FROM alumni_info LIKE 'profile_image_path'");
if ($imageColumn && $imageColumn->num_rows === 0) $conn->query("ALTER TABLE alumni_info ADD profile_image_path VARCHAR(255) NULL");
$ojtImagesColumn = $conn->query("SHOW COLUMNS FROM alumni_info LIKE 'ojt_image_paths'");
if ($ojtImagesColumn && $ojtImagesColumn->num_rows === 0) $conn->query("ALTER TABLE alumni_info ADD ojt_image_paths TEXT NULL");
$studyImagesColumn = $conn->query("SHOW COLUMNS FROM alumni_info LIKE 'study_image_paths'");
if ($studyImagesColumn && $studyImagesColumn->num_rows === 0) $conn->query("ALTER TABLE alumni_info ADD study_image_paths TEXT NULL");
$workImagesColumn = $conn->query("SHOW COLUMNS FROM alumni_info LIKE 'work_image_paths'");
if ($workImagesColumn && $workImagesColumn->num_rows === 0) $conn->query("ALTER TABLE alumni_info ADD work_image_paths TEXT NULL");

// Simulasi ID pengguna daripada sesi log masuk (default kepada 1 jika tiada sesi)
$userId = (int) ($_SESSION['user_id'] ?? 0);
if ($userId <= 0) { header('Location: ../LOGIN_PAGE/login.php'); exit(); }
if (($_SESSION['user_role'] ?? 'alumni') !== 'alumni') { header('Location: ../Dashboard_page/Dashboard.php'); exit(); }

$message = "";
$toastClass = "";

function ojtStoreMediaUpload($upload, $mediaType) {
    if (!isset($upload) || $upload['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }

    if ($upload['error'] !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'Muat naik fail gagal. Cuba semula.'];
    }

    if ($upload['size'] > 25 * 1024 * 1024) {
        return ['path' => null, 'error' => 'Saiz setiap fail mesti 25 MB atau kurang.'];
    }

    $imageTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];
    $videoTypes = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov'
    ];
    $allowedTypes = $mediaType === 'image' ? $imageTypes : $videoTypes;
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($upload['tmp_name']);

    if (!isset($allowedTypes[$mimeType])) {
        $label = $mediaType === 'image' ? 'JPG, PNG atau WEBP' : 'MP4, WEBM atau MOV';
        return ['path' => null, 'error' => 'Format ' . $mediaType . ' tidak disokong. Pilih ' . $label . '.'];
    }

    $subfolder = $mediaType === 'image' ? 'images' : 'videos';
    $uploadDirectory = __DIR__ . '/uploads/ojt/' . $subfolder;
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
        return ['path' => null, 'error' => 'Folder simpanan media tidak dapat disediakan.'];
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
    if (!move_uploaded_file($upload['tmp_name'], $uploadDirectory . '/' . $fileName)) {
        return ['path' => null, 'error' => 'Fail media tidak dapat disimpan. Cuba sekali lagi.'];
    }

    return ['path' => 'uploads/ojt/' . $subfolder . '/' . $fileName, 'error' => null];
}

function storeImageUploads($upload, $folder) {
    if (!$upload || empty($upload['name'])) return ['paths' => [], 'error' => null];
    $names = is_array($upload['name']) ? $upload['name'] : [$upload['name']];
    $count = count(array_filter($names, static fn($name) => $name !== ''));
    if ($count > 5) return ['paths' => [], 'error' => 'Muat naik maksimum 5 gambar bagi setiap bahagian.'];
    $paths = [];
    foreach (array_keys($names) as $index) {
        if ($names[$index] === '') continue;
        $file = [];
        foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $key) {
            $file[$key] = is_array($upload[$key] ?? null) ? ($upload[$key][$index] ?? null) : ($upload[$key] ?? null);
        }
        $result = ojtStoreMediaUpload($file, 'image');
        if ($result['error']) {
            foreach ($paths as $path) ojtRemoveMediaFile($path);
            return ['paths' => [], 'error' => $result['error']];
        }
        if ($result['path']) {
            $source = __DIR__ . '/' . $result['path'];
            $directory = __DIR__ . '/uploads/' . $folder . '/images';
            if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
                ojtRemoveMediaFile($result['path']);
                foreach ($paths as $path) ojtRemoveMediaFile($path);
                return ['paths' => [], 'error' => 'Folder simpanan gambar tidak dapat disediakan.'];
            }
            $newPath = 'uploads/' . $folder . '/images/' . basename($source);
            if ($newPath !== $result['path'] && !rename($source, __DIR__ . '/' . $newPath)) {
                ojtRemoveMediaFile($result['path']);
                foreach ($paths as $path) ojtRemoveMediaFile($path);
                return ['paths' => [], 'error' => 'Gambar tidak dapat disimpan. Cuba semula.'];
            }
            $paths[] = $newPath;
        }
    }
    return ['paths' => $paths, 'error' => null];
}

function normalizeImagePaths($value) {
    if (!$value) return [];
    $decoded = json_decode((string) $value, true);
    if (is_array($decoded)) return array_values(array_filter($decoded, 'is_string'));
    return [(string) $value];
}

function ojtRemoveMediaFile($relativePath) {
    if (!preg_match('#^uploads/(ojt|study|work)/(images|videos)/[a-f0-9]{32}\\.(jpg|png|webp|mp4|webm|mov)$#i', (string) $relativePath)) {
        return;
    }

    $filePath = __DIR__ . '/' . $relativePath;
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}

// Ambil notifikasi daripada Redirect (PRG Pattern)
if (isset($_GET['status']) && $_GET['status'] === 'success') {
    $message = "✓ Maklumat berjaya disimpan ke pangkalan data!";
    $toastClass = "show";
}

// 1. PROSES SIMPAN / KEMASKINI DATA (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName   = trim($_POST['fullName'] ?? '');
    $ic         = trim($_POST['ic'] ?? '');
    $gender     = $_POST['gender'] ?? '';
    $birthDate  = !empty($_POST['birthDate']) ? $_POST['birthDate'] : NULL;
    $email      = trim($_POST['email'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $gradYear   = trim($_POST['graduationYear'] ?? '');
    $program    = trim($_POST['program'] ?? '');
    $state      = trim($_POST['state'] ?? '');
    $district   = trim($_POST['district'] ?? '');
    $address    = trim($_POST['address'] ?? '');
    $employment = $_POST['employment'] ?? 'not-working';
    if (!in_array($employment, ['working', 'not-working', 'studying'], true)) $employment = 'not-working';
    $company = $employment === 'working' ? trim($_POST['company'] ?? '') : '';
    $position = $employment === 'working' ? trim($_POST['position'] ?? '') : '';
    $furtherStudy = $employment === 'studying' ? 'Ya' : 'Tidak';
    $institution = $employment === 'studying' ? trim($_POST['institution'] ?? '') : '';
    $studyProgram = $employment === 'studying' ? trim($_POST['studyProgram'] ?? '') : '';
    $ojtLocation = trim($_POST['ojtLocation'] ?? '');
    $ojtExperience = trim($_POST['ojtExperience'] ?? '');

    // Semak jika rekod pengguna sudah ada dalam jadual alumni_info
    $checkStmt = $conn->prepare("SELECT id, ojt_image_path, ojt_image_paths, study_image_paths, work_image_paths, ojt_video_path, ojt_media_path FROM alumni_info WHERE user_id = ?");
    $checkStmt->bind_param("i", $userId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    $existingRecord = $checkResult->fetch_assoc();
    $previousImagePaths = normalizeImagePaths($existingRecord['ojt_image_paths'] ?? '');
    if (!$previousImagePaths) $previousImagePaths = normalizeImagePaths($existingRecord['ojt_image_path'] ?? '');
    $previousStudyImagePaths = normalizeImagePaths($existingRecord['study_image_paths'] ?? '');
    $previousWorkImagePaths = normalizeImagePaths($existingRecord['work_image_paths'] ?? '');
    $previousVideoPath = $existingRecord['ojt_video_path'] ?? '';
    $legacyMediaPath = $existingRecord['ojt_media_path'] ?? '';
    if ($legacyMediaPath && !$previousImagePaths && !$previousVideoPath) {
        $legacyExtension = strtolower(pathinfo($legacyMediaPath, PATHINFO_EXTENSION));
        if (in_array($legacyExtension, ['jpg', 'jpeg', 'png', 'webp'], true)) $previousImagePaths = [$legacyMediaPath];
        elseif (in_array($legacyExtension, ['mp4', 'webm', 'mov'], true)) $previousVideoPath = $legacyMediaPath;
    }
    $uploadError = ($employment === 'studying' && ($institution === '' || $studyProgram === ''))
        ? 'Sila isi institusi dan kos/program pengajian.' : '';

    // Kekalkan media sedia ada jika pengguna tidak pilih fail baharu.
    $imageResult = storeImageUploads($_FILES['ojtImages'] ?? null, 'ojt');
    $studyImageResult = $employment === 'studying' ? storeImageUploads($_FILES['studyImages'] ?? null, 'study') : ['paths' => [], 'error' => null];
    $workImageResult = $employment === 'working' ? storeImageUploads($_FILES['workImages'] ?? null, 'work') : ['paths' => [], 'error' => null];
    $videoResult = ojtStoreMediaUpload($_FILES['ojtVideo'] ?? null, 'video');
    $newOjtImagePaths = $imageResult['paths'] ?: $previousImagePaths;
    $newStudyImagePaths = $employment === 'studying' ? ($studyImageResult['paths'] ?: $previousStudyImagePaths) : [];
    $newWorkImagePaths = $employment === 'working' ? ($workImageResult['paths'] ?: $previousWorkImagePaths) : [];
    $newVideoPath = $videoResult['path'] ?? '';
    if ($imageResult['error'] || $studyImageResult['error'] || $workImageResult['error'] || $videoResult['error']) {
        $uploadError = $imageResult['error'] ?: ($studyImageResult['error'] ?: ($workImageResult['error'] ?: $videoResult['error']));
        foreach ($imageResult['paths'] as $path) ojtRemoveMediaFile($path);
        foreach ($studyImageResult['paths'] as $path) ojtRemoveMediaFile($path);
        foreach ($workImageResult['paths'] as $path) ojtRemoveMediaFile($path);
        if ($newVideoPath) ojtRemoveMediaFile($newVideoPath);
    }
    $ojtImageJson = json_encode($newOjtImagePaths, JSON_UNESCAPED_SLASHES);
    $studyImageJson = json_encode($newStudyImagePaths, JSON_UNESCAPED_SLASHES);
    $workImageJson = json_encode($newWorkImagePaths, JSON_UNESCAPED_SLASHES);
    $ojtImagePath = $newOjtImagePaths[0] ?? '';
    $videoPathToSave = $newVideoPath ?: $previousVideoPath;

    if ($uploadError === '' && $existingRecord) {
        // Kemaskini Rekod Sedia Ada
        $stmt = $conn->prepare("UPDATE alumni_info SET 
            full_name=?, ic=?, gender=?, birth_date=?, email=?, phone=?, 
            graduation_year=?, program=?, state=?, district=?, address=?, 
            employment_status=?, company=?, position=?, work_image_paths=?, further_study=?, institution=?, study_program=?, ojt_location=?, ojt_experience=?, ojt_image_path=?, ojt_image_paths=?, study_image_paths=?, ojt_video_path=?
            WHERE user_id=?");
        $stmt->bind_param(str_repeat('s', 24) . 'i',
            $fullName, $ic, $gender, $birthDate, $email, $phone, 
            $gradYear, $program, $state, $district, $address, 
            $employment, $company, $position, $workImageJson, $furtherStudy, $institution, $studyProgram, $ojtLocation, $ojtExperience,
            $ojtImagePath, $ojtImageJson, $studyImageJson, $videoPathToSave, $userId
        );
    } elseif ($uploadError === '') {
        // Tambah Rekod Baru
        $stmt = $conn->prepare("INSERT INTO alumni_info 
            (user_id, full_name, ic, gender, birth_date, email, phone, 
            graduation_year, program, state, district, address, employment_status, company, position, work_image_paths, further_study, institution, study_program,
            ojt_location, ojt_experience, ojt_image_path, ojt_image_paths, study_image_paths, ojt_video_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('i' . str_repeat('s', 24),
            $userId, $fullName, $ic, $gender, $birthDate, $email, $phone, 
            $gradYear, $program, $state, $district, $address, $employment, $company, $position, $workImageJson, $furtherStudy, $institution, $studyProgram,
            $ojtLocation, $ojtExperience, $ojtImagePath, $ojtImageJson, $studyImageJson, $newVideoPath
        );
    }

    if ($uploadError !== '') {
        foreach ($imageResult['paths'] as $path) ojtRemoveMediaFile($path);
        foreach ($studyImageResult['paths'] as $path) ojtRemoveMediaFile($path);
        foreach ($workImageResult['paths'] as $path) ojtRemoveMediaFile($path);
        if ($newVideoPath) ojtRemoveMediaFile($newVideoPath);
        $message = $uploadError;
        $toastClass = 'show';
    } elseif ($stmt->execute()) {
        if ($imageResult['paths']) foreach ($previousImagePaths as $path) ojtRemoveMediaFile($path);
        if ($studyImageResult['paths'] || $employment !== 'studying') foreach ($previousStudyImagePaths as $path) ojtRemoveMediaFile($path);
        if ($workImageResult['paths'] || $employment !== 'working') foreach ($previousWorkImagePaths as $path) ojtRemoveMediaFile($path);
        if ($newVideoPath && $previousVideoPath && $newVideoPath !== $previousVideoPath) ojtRemoveMediaFile($previousVideoPath);
        header("Location: alumni.php?status=success");
        exit();
    } else {
        foreach ($imageResult['paths'] as $path) ojtRemoveMediaFile($path);
        foreach ($studyImageResult['paths'] as $path) ojtRemoveMediaFile($path);
        foreach ($workImageResult['paths'] as $path) ojtRemoveMediaFile($path);
        if ($newVideoPath) ojtRemoveMediaFile($newVideoPath);
        $message = "Ralat: " . $stmt->error;
        $toastClass = "show";
    }
}

// 2. AMBIL DATA DARI DATABASE (READ)
$sqlStmt = $conn->prepare("SELECT * FROM alumni_info WHERE user_id = ?");
$sqlStmt->bind_param("i", $userId);
$sqlStmt->execute();
$result = $sqlStmt->get_result();
$data = $result->fetch_assoc();
$ojtImagePaths = normalizeImagePaths($data['ojt_image_paths'] ?? '');
if (!$ojtImagePaths) $ojtImagePaths = normalizeImagePaths($data['ojt_image_path'] ?? '');
$studyImagePaths = normalizeImagePaths($data['study_image_paths'] ?? '');
$workImagePaths = normalizeImagePaths($data['work_image_paths'] ?? '');
$ojtVideoPath = $data['ojt_video_path'] ?? '';
$legacyMediaPath = $data['ojt_media_path'] ?? '';
if ($legacyMediaPath && !$ojtImagePaths && !$ojtVideoPath) {
    $legacyExtension = strtolower(pathinfo($legacyMediaPath, PATHINFO_EXTENSION));
    if (in_array($legacyExtension, ['jpg', 'jpeg', 'png', 'webp'], true)) $ojtImagePaths = [$legacyMediaPath];
    elseif (in_array($legacyExtension, ['mp4', 'webm', 'mov'], true)) $ojtVideoPath = $legacyMediaPath;
}

// Logik Pembolehubah Pemaparan
$hasData = !empty($data);
$employmentValue = strtolower(trim($data['employment_status'] ?? ''));
$isStudying = in_array(strtolower(trim($data['further_study'] ?? '')), ['ya', 'yes', 'sedang belajar'], true) || in_array($employmentValue, ['studying', 'pengajian'], true);
$isWorking = in_array($employmentValue, ['working', 'bekerja', 'bekerja sepenuh masa', 'bekerja sendiri'], true) && !$isStudying;
$selectedEmployment = $isStudying ? 'studying' : ($isWorking ? 'working' : 'not-working');

$percent     = $hasData ? "100%" : "0%";
$percentSub  = $hasData ? "Lengkap" : "Belum diisi";
$displayName = $hasData ? htmlspecialchars($data['full_name']) : "Pengguna Baru";
$displayProg = $hasData ? htmlspecialchars($data['program']) : "-";
$displayState= $hasData ? htmlspecialchars($data['state']) : "-";
$displayDist = $hasData ? htmlspecialchars($data['district']) : "-";
$lastUpdate  = $hasData ? date('d/m/Y', strtotime($data['updated_at'])) : "--/--/----";

// Inisial Nama (Contoh: Ahmad Hakimi -> AH)
$initials = "?";
if ($hasData && !empty($data['full_name'])) {
    $words = explode(" ", trim($data['full_name']));
    $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
}

// Status Pekerjaan
$empStatusText = "Tiada";
$empStatusClass = "text-grey";
$jobTag = '<span class="dot grey-dot"></span> Belum diisi';
$jobTitleDisp = "-";

if ($hasData) {
    if ($isStudying) {
        $jobTag = '<span class="dot"></span> Menyambung Pengajian';
        $jobTitleDisp = htmlspecialchars(trim(($data['study_program'] ?? '') . ' · ' . ($data['institution'] ?? ''), ' ·'));
    } elseif ($isWorking) {
        $empStatusText = "Bekerja";
        $empStatusClass = "text-green";
        $jobTag = '<span class="dot"></span> Sudah Bekerja';
        $jobTitleDisp = htmlspecialchars($data['position']) . " (" . htmlspecialchars($data['company']) . ")";
    } else {
        $empStatusText = "Belum Bekerja";
        $empStatusClass = "text-orange";
        $jobTag = '<span class="dot orange-dot"></span> Belum Bekerja';
        $jobTitleDisp = "Mencari Pekerjaan";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pemuka Alumni - PTA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Kemaskini nama fail CSS di sini -->
    <link rel="stylesheet" href="alumni.css?v=turquoise-1">
    <link rel="stylesheet" href="../ui-motion.css?v=2">
</head>
<body>

    <!-- Top Navbar -->
    <header class="navbar">
        <button type="button" class="mobile-menu" id="mobileMenu" aria-label="Buka menu" aria-expanded="false">☰</button>
        <div class="nav-brand">
            <div class="logo-box">A</div>
            <div class="brand-text">
                <span class="brand-title">ALUMNI</span>
                <span class="brand-subtitle">Management System</span>
            </div>
        </div>
        <!-- <div class="nav-user">
            <i class="fa-solid fa-shapes nav-icon"></i>
            <div class="user-avatar"><?php if (!empty($data['profile_image_path'])): ?><img src="<?= htmlspecialchars($data['profile_image_path']) ?>" alt="Gambar profil"><?php else: ?><?= $initials ?><?php endif; ?></div>
            <div class="user-info">
                <span class="user-name"><?= $displayName ?></span>
                <span class="user-role">Alumni</span>
            </div>
        </div> -->
    </header>

    <div class="main-container" id="mainLayout">
        <!-- Sidebar Navigation -->
        <aside class="sidebar" id="sidebar">
            <div class="menu-label">MENU UTAMA</div>
            <ul class="nav-menu">
                <li class="menu-item active">
                    <a href="#dashboard"><span class="menu-icon"><i class="fa-solid fa-table-columns"></i></span><span>Papan Pemuka</span></a>
                </li>
                <li class="menu-item">
                    <a href="#profile"><span class="menu-icon"><i class="fa-regular fa-user"></i></span><span>Profil Saya</span></a>
                </li>
            </ul>
            <div class="sidebar-bottom">
                <form class="logout-form" action="../logout.php" method="post">
                    <button class="logout-button" type="submit"><span class="logout-icon" aria-hidden="true">↪</span><span>Log Keluar</span></button>
                </form>
            </div>
        </aside>
        <button type="button" class="sidebar-overlay" id="sidebarOverlay" aria-label="Tutup menu"></button>

        <!-- Main Content Area -->
        <main class="content" id="dashboard">
            <div class="content-header">
                <div>
                    <span class="sub-heading">STATUS ALUMNI</span>
                    <h1>Status Alumni</h1>
                    <p class="sub-text">Cari dan semak profil alumni.</p>
                </div>
            </div>

            <!-- Welcome Card -->
            <div class="welcome-card">
                <div class="welcome-text">
                    <span class="badge-text">SELAMAT DATANG KEMBALI</span>
                    <h2><?= $displayName ?> 👋</h2>
                    <p><?= $hasData ? 'Lengkapkan maklumat profil anda untuk memastikan rekod alumni sentiasa dikemaskini.' : 'Sila lengkapkan borang di bawah untuk mendaftarkan rekod anda.' ?></p>
                </div>
                <div class="welcome-avatar">
                    <div class="avatar-icon">🎓</div>
                </div>
            </div>

            <!-- Dynamic Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue-bg"><i class="fa-regular fa-circle-dot"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">PROFIL</span>
                        <span class="stat-value"><?= $percent ?></span>
                        <span class="stat-sub"><?= $percentSub ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green-bg"><i class="fa-solid fa-check"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">STATUS</span>
                        <span class="stat-value <?= $empStatusClass ?>"><?= $empStatusText ?></span>
                        <span class="stat-sub">Status semasa</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange-bg"><i class="fa-regular fa-clock"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">KEMASKINI</span>
                        <span class="stat-value"><?= $lastUpdate ?></span>
                        <span class="stat-sub">Kemaskini terakhir</span>
                    </div>
                </div>
            </div>

            <!-- Profile Summary Section -->
            <div class="profile-section" id="profile">
                <div class="section-header">
                    <h2>Maklumat Alumni</h2>
                    <!-- <button class="btn-primary" id="btn-edit">Kemaskini Profil &rarr;</button> -->
                    <a href="borang_profile.php" class="btn-primary">
                        Kemaskini Profil &rarr;
                    </a>
                </div>

                <div class="profile-card">
                    <div class="profile-left">
                        <div class="large-avatar"><?php if (!empty($data['profile_image_path'])): ?><img src="<?= htmlspecialchars($data['profile_image_path']) ?>" alt="Gambar profil"><?php else: ?><?= $initials ?><?php endif; ?></div>
                    </div>
                    <div class="profile-right">
                        <div class="info-group"><label>Nama Penuh</label><p><?= $displayName ?></p></div>
                        <div class="info-group"><label>Program</label><p><?= $displayProg ?></p></div>
                        <div class="info-group"><label>Negeri Asal</label><p><?= $displayState ?></p></div>
                        <div class="info-group"><label>Daerah</label><p><?= $displayDist ?></p></div>
                        <div class="info-group"><label>Status Semasa</label><p class="status-tag"><?= $jobTag ?></p></div>
                        <div class="info-group"><label>Maklumat Kerjaya / Pengajian</label><p><?= $jobTitleDisp ?></p></div>
                    </div>
                </div>
                <div class="ojt-shared-card">
                    <div class="ojt-shared-heading">
                        <span class="ojt-shared-icon">✦</span>
                        <div><h3>Pengalaman OJT</h3><p>Perkongsian tempat dan pengalaman latihan industri.</p></div>
                    </div>
                    <?php if (!empty($data['ojt_location']) || !empty($data['ojt_experience']) || !empty($ojtImagePaths) || !empty($ojtVideoPath)): ?>
                        <?php if (!empty($data['ojt_location'])): ?><p class="ojt-location"><strong>Tempat OJT:</strong> <?= htmlspecialchars($data['ojt_location']) ?></p><?php endif; ?>
                        <?php if (!empty($data['ojt_experience'])): ?><p class="ojt-experience-text"><?= nl2br(htmlspecialchars($data['ojt_experience'])) ?></p><?php endif; ?>
                        <?php if ($ojtImagePaths || $ojtVideoPath): ?>
                            <div class="ojt-shared-media-grid">
                                <?php foreach ($ojtImagePaths as $index => $imagePath): ?><figure class="ojt-media-preview"><figcaption><i class="fa-regular fa-image"></i> Gambar OJT <?= $index + 1 ?></figcaption><img src="<?= htmlspecialchars($imagePath) ?>" alt="Gambar pengalaman OJT <?= $index + 1 ?>"></figure><?php endforeach; ?>
                                <?php if ($ojtVideoPath): ?><figure class="ojt-media-preview"><figcaption><i class="fa-solid fa-film"></i> Video OJT</figcaption><video controls preload="metadata"><source src="<?= htmlspecialchars($ojtVideoPath) ?>"></video></figure><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="ojt-empty">Belum ada pengalaman OJT dikongsi. Anda boleh tambah perkongsian di borang di bawah.</p>
                    <?php endif; ?>
                </div>
                <?php if ($isStudying || $studyImagePaths): ?><div class="ojt-shared-card study-shared-card"><div class="ojt-shared-heading"><span class="ojt-shared-icon">🎓</span><div><h3>Pengajian Semasa</h3><p><?= htmlspecialchars($data['study_program'] ?? '') ?><?= !empty($data['institution']) ? ' · ' . htmlspecialchars($data['institution']) : '' ?></p></div></div><?php if ($studyImagePaths): ?><div class="ojt-shared-media-grid"><?php foreach ($studyImagePaths as $index => $imagePath): ?><figure class="ojt-media-preview"><figcaption><i class="fa-regular fa-image"></i> Gambar Pengajian <?= $index + 1 ?></figcaption><img src="<?= htmlspecialchars($imagePath) ?>" alt="Gambar pengajian <?= $index + 1 ?>"></figure><?php endforeach; ?></div><?php endif; ?></div><?php endif; ?>
                <?php if ($isWorking || $workImagePaths): ?><div class="ojt-shared-card work-shared-card"><div class="ojt-shared-heading"><span class="ojt-shared-icon">💼</span><div><h3>Pengalaman Kerja</h3><p><?= htmlspecialchars(trim(($data['position'] ?? '') . ' · ' . ($data['company'] ?? ''), ' ·')) ?></p></div></div><?php if ($workImagePaths): ?><div class="ojt-shared-media-grid"><?php foreach ($workImagePaths as $index => $imagePath): ?><figure class="ojt-media-preview"><figcaption><i class="fa-regular fa-image"></i> Gambar Kerja <?= $index + 1 ?></figcaption><img src="<?= htmlspecialchars($imagePath) ?>" alt="Gambar kerja <?= $index + 1 ?>"></figure><?php endforeach; ?></div><?php endif; ?></div><?php endif; ?>
            </div>

            <!-- BORANG ALUMNI -->
            <!-- <div class="form-container-wrapper" id="formWrapper">
                <form method="POST" action="alumni.php" class="form-card" enctype="multipart/form-data">
                    <div class="form-title">
                        <h1>Borang Maklumat Alumni</h1>
                        <p>Sila lengkapkan maklumat anda dengan betul.</p>
                    </div>

                    
                    <div class="section-title"><span>01</span><h2>Maklumat Peribadi</h2></div>
                    <div class="form-grid">
                        <div class="form-group full">
                            <label>Nama Penuh <span>*</span></label>
                            <input type="text" name="fullName" value="<?= htmlspecialchars($data['full_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>No. Kad Pengenalan <span>*</span></label>
                            <input type="text" name="ic" value="<?= htmlspecialchars($data['ic'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Jantina <span>*</span></label>
                            <select name="gender" required>
                                <option value="">Pilih jantina</option>
                                <option value="Lelaki" <?= (isset($data['gender']) && $data['gender'] == 'Lelaki') ? 'selected' : '' ?>>Lelaki</option>
                                <option value="Perempuan" <?= (isset($data['gender']) && $data['gender'] == 'Perempuan') ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Tarikh Lahir</label>
                            <input type="date" name="birthDate" value="<?= htmlspecialchars($data['birth_date'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Emel</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($data['email'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>No. Telefon</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($data['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Tahun Tamat</label>
                            <input type="text" name="graduationYear" value="<?= htmlspecialchars($data['graduation_year'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Program / Kursus <span>*</span></label>
                            <input type="text" name="program" value="<?= htmlspecialchars($data['program'] ?? '') ?>" required>
                        </div>
                    </div>

                    
                    <div class="section-title"><span>02</span><h2>Maklumat Asal</h2></div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Negeri Asal <span>*</span></label>
                            <input type="text" name="state" value="<?= htmlspecialchars($data['state'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Daerah Asal <span>*</span></label>
                            <input type="text" name="district" value="<?= htmlspecialchars($data['district'] ?? '') ?>" required>
                        </div>
                        <div class="form-group full">
                            <label>Alamat Semasa</label>
                            <textarea name="address" rows="3"><?= htmlspecialchars($data['address'] ?? '') ?></textarea>
                        </div>
                    </div>

                    
                    <div class="section-title"><span>03</span><h2>Status Pekerjaan</h2></div>
                    <div class="employment-options">
                        <label class="employment-card <?= $selectedEmployment === 'working' ? 'active' : '' ?>" id="workingCard">
                            <input type="radio" name="employment" value="working" <?= $selectedEmployment === 'working' ? 'checked' : '' ?>>
                            <div class="employment-content"><strong>Sudah Bekerja</strong></div>
                        </label>

                        <label class="employment-card <?= $selectedEmployment === 'not-working' ? 'active' : '' ?>" id="notWorkingCard">
                            <input type="radio" name="employment" value="not-working" <?= $selectedEmployment === 'not-working' ? 'checked' : '' ?>>
                            <div class="employment-content"><strong>Belum Bekerja</strong></div>
                        </label>
                        <label class="employment-card <?= $selectedEmployment === 'studying' ? 'active' : '' ?>" id="studyingCard">
                            <input type="radio" name="employment" value="studying" <?= $selectedEmployment === 'studying' ? 'checked' : '' ?>>
                            <div class="employment-content"><strong>Menyambung Pengajian</strong></div>
                        </label>
                    </div>

                    <div class="job-section" id="jobSection" style="display: <?= $selectedEmployment === 'working' ? 'block' : 'none' ?>;">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Nama Syarikat</label>
                                <input type="text" name="company" value="<?= htmlspecialchars($data['company'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label>Jawatan</label>
                                <input type="text" name="position" value="<?= htmlspecialchars($data['position'] ?? '') ?>">
                            </div>
                            <div class="form-group full"><label>Gambar Semasa Bekerja</label><p class="upload-help">Pilih maksimum 5 gambar (JPG, PNG atau WEBP; maksimum 25 MB setiap satu).</p><label class="ojt-file-picker" for="workImages"><i class="fa-solid fa-arrow-up-from-bracket"></i><span>Pilih gambar kerja</span><small>Maksimum 5 gambar</small></label><input class="ojt-file-input" type="file" name="workImages[]" id="workImages" accept="image/jpeg,image/png,image/webp" multiple><div class="ojt-upload-preview" id="workImagesPreview" aria-live="polite"></div></div>
                        </div>
                    </div>

                    <div class="job-section" id="studySection" style="display: <?= $selectedEmployment === 'studying' ? 'block' : 'none' ?>;">
                        <div class="form-grid">
                            <div class="form-group"><label>Kos / Program Pengajian <span>*</span></label><input type="text" name="studyProgram" id="studyProgram" maxlength="180" value="<?= htmlspecialchars($data['study_program'] ?? '') ?>"></div>
                            <div class="form-group"><label>Institusi Pengajian <span>*</span></label><input type="text" name="institution" id="institution" maxlength="180" value="<?= htmlspecialchars($data['institution'] ?? '') ?>"></div>
                            <div class="form-group full"><label>Gambar Semasa Pengajian</label><p class="upload-help">Pilih maksimum 5 gambar (JPG, PNG atau WEBP; maksimum 25 MB setiap satu).</p><label class="ojt-file-picker" for="studyImages"><i class="fa-solid fa-arrow-up-from-bracket"></i><span>Pilih gambar pengajian</span><small>Maksimum 5 gambar</small></label><input class="ojt-file-input" type="file" name="studyImages[]" id="studyImages" accept="image/jpeg,image/png,image/webp" multiple><div class="ojt-upload-preview" id="studyImagesPreview" aria-live="polite"></div></div>
                        </div>
                    </div>

                    
                    <div class="section-title"><span>04</span><h2>Pengalaman OJT</h2></div>
                    <p class="ojt-form-intro">Kongsi tempat alumni menjalani OJT dan pengalaman yang boleh membantu alumni lain.</p>
                    <div class="form-grid ojt-form-grid">
                        <div class="form-group full">
                            <label>Tempat / Organisasi OJT</label>
                            <input type="text" name="ojtLocation" maxlength="180" placeholder="Contoh: Syarikat atau organisasi tempat OJT" value="<?= htmlspecialchars($data['ojt_location'] ?? '') ?>">
                        </div>
                        <div class="form-group full">
                            <label>Pengalaman OJT</label>
                            <textarea name="ojtExperience" rows="5" maxlength="3000" placeholder="Ceritakan tugasan, kemahiran atau pengalaman menarik semasa OJT..."><?= htmlspecialchars($data['ojt_experience'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group full">
                            <div class="ojt-upload-heading"><span class="ojt-upload-kicker">MEDIA OJT</span><h3>Kongsi pengalaman melalui visual</h3><p>Pilih gambar, video atau kedua-duanya. Setiap jenis media ada ruang dan pratonton tersendiri.</p></div>
                            <div class="ojt-upload-grid">
                                <section class="ojt-upload-card image-upload-card"><div class="ojt-upload-card-top"><span class="ojt-upload-number">01</span><span class="ojt-upload-icon"><i class="fa-regular fa-image"></i></span></div><h4>Gambar</h4><p>Foto tempat latihan, aktiviti atau hasil kerja.</p><label class="ojt-file-picker" for="ojtImages"><i class="fa-solid fa-arrow-up-from-bracket"></i><span>Pilih hingga 5 gambar</span><small>JPG · PNG · WEBP · Maks. 25 MB setiap gambar</small></label><input class="ojt-file-input" type="file" name="ojtImages[]" id="ojtImages" accept="image/jpeg,image/png,image/webp" multiple><div class="ojt-upload-preview" id="ojtImagesPreview" aria-live="polite"></div></section>
                                <section class="ojt-upload-card video-upload-card"><div class="ojt-upload-card-top"><span class="ojt-upload-number">02</span><span class="ojt-upload-icon"><i class="fa-solid fa-film"></i></span></div><h4>Video</h4><p>Klip ringkas suasana atau cerita OJT anda.</p><label class="ojt-file-picker" for="ojtVideo"><i class="fa-solid fa-arrow-up-from-bracket"></i><span>Pilih video</span><small>MP4 · WEBM · MOV · Maks. 25 MB</small></label><input class="ojt-file-input" type="file" name="ojtVideo" id="ojtVideo" accept="video/mp4,video/webm,video/quicktime"><div class="ojt-upload-preview" id="ojtVideoPreview" aria-live="polite"></div></section>
                            </div>
                            <small class="upload-help">Fail baharu bagi kategori yang sama akan menggantikan fail lama. Gambar dan video boleh disimpan serentak; jumlah semua fail maksimum 35 MB bagi satu simpanan.</small>
                        </div>
                    </div>

                    <div class="submit-section">
                        <button type="submit" class="save-button">Simpan Maklumat ke Database</button>
                    </div>
                </form>
            </div>
        </main>
    </div> -->

    <!-- Toast Notification -->
    <div class="toast <?= $toastClass ?>" id="toast">
        <?= $message ?>
    </div>

    <!-- Kemaskini nama fail JS di sini -->
    <script src="alumni.js?v=5"></script>
    <script src="../ui-motion-reveal.js?v=2" defer></script>
</body>
</html>
