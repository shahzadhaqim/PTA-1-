<?php
require_once __DIR__ . '/../LOGIN_PAGE/auth_helpers.php';
requireRole('pensyarah', '../LOGIN_PAGE/login.php');
// Halaman berasingan berkongsi rangka navigasi dan data alumni.
$page = $page ?? 'pensyarah';
$pageTitles = ['dashboard' => 'Papan Pemuka', 'pensyarah' => 'Status Alumni', 'ojt' => 'Maklumat OJT'];
$pageTitle = $pageTitles[$page] ?? 'Status Alumni';
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Alumni</title>

    <link rel="stylesheet" href="pensyarah.css?v=turquoise-1">
    <link rel="stylesheet" href="../ui-motion.css?v=2">
</head>

<body>

    <div class="app">
        <aside class="sidebar" id="sidebar">
            <div class="brand">
                <div class="brand-logo">P</div>
                <div class="brand-text"><h2>Pensyarah</h2></div>
            </div>
            <div class="menu-title">MENU UTAMA</div>
            <nav class="sidebar-menu">
                <a class="menu-item <?= $page === 'dashboard' ? 'active' : '' ?>" href="dashboard.php"><span class="icon">▦</span><span>Papan Pemuka</span></a>
                <a class="menu-item <?= $page === 'pensyarah' ? 'active' : '' ?>" href="pensyarah.php"><span class="icon">♙</span><span>Status Alumni</span></a>
                <a class="menu-item <?= $page === 'ojt' ? 'active' : '' ?>" href="ojt.php"><span class="icon">⌖</span><span>Maklumat OJT</span></a>
            </nav>
            <div class="sidebar-bottom">
                <form class="logout-form" action="logout.php" method="post">
                    <button class="logout-button" type="submit"><span class="logout-icon" aria-hidden="true">↪</span><span>Log Keluar</span></button>
                </form>
            </div>
        </aside>

        <main class="main">
            <header class="topbar">
                <button class="mobile-menu" id="mobileMenu" aria-label="Buka menu">☰</button>
                <div class="page-heading"><h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1><p><?= $page === 'pensyarah' ? 'Cari dan semak profil alumni.' : ($page === 'ojt' ? 'Semak perkongsian pengalaman latihan industri alumni.' : 'Ringkasan rekod dan perkembangan alumni.') ?></p></div>
            </header>

            <div class="content">
                <?php if ($page === 'dashboard'): ?><section class="welcome-banner">
                    <div><span class="welcome-label">ALUMNI MANAGEMENT</span><h2>Selamat datang, Pensyarah 👋</h2><p>Pantau rekod dan perkembangan kerjaya alumni Jabatan Teknologi Maklumat.</p></div>
                    <div class="welcome-icon">🎓</div>
                </section><?php endif; ?>
                <?php if ($page === 'dashboard'): ?>
                <section class="stats-grid lecturer-stats" aria-label="Ringkasan alumni">
                    <article class="stat-card"><div class="stat-icon blue">👥</div><div class="stat-info"><span>Jumlah Alumni</span><h3 id="totalCount">—</h3></div></article>
                    <article class="stat-card"><div class="stat-icon green">💼</div><div class="stat-info"><span>Sudah Bekerja</span><h3 id="workingMetric">0</h3></div></article>
                    <article class="stat-card"><div class="stat-icon purple">🎓</div><div class="stat-info"><span>Sambung Pengajian</span><h3 id="studyMetric">0</h3></div></article>
                </section>
                <?php endif; ?>

            <?php if ($page === 'pensyarah'): ?>
            <div class="main-container" id="directory">


        <!-- SEARCH AREA -->
        <section class="search-area">

            <div class="search-title">

                <span>
                    CARIAN DIREKTORI
                </span>

                <h2>
                    Cari Alumni
                </h2>

            </div>


            <div class="search-input">

                <span class="search-icon">
                    ⌕
                </span>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Cari nama alumni, syarikat atau jawatan..."
                >

            </div>

        </section>



        <!-- FILTER -->
        <section class="directory-control">

            <div class="status-filter">

                <button
                    class="status-btn active"
                    data-status="all"
                >
                    Semua Alumni
                </button>

                <button
                    class="status-btn"
                    data-status="working"
                >
                    <i class="dot green"></i>
                    Sudah Bekerja
                </button>

                <button
                    class="status-btn"
                    data-status="not-working"
                >
                    <i class="dot orange"></i>
                    Belum Bekerja
                </button>

                <button
                    class="status-btn"
                    data-status="studying"
                >
                    <i class="dot purple"></i>
                    Sambung Pengajian
                </button>

            </div>


            <div class="select-filters">

                <select id="yearFilter">

                    <option value="all">
                        Semua Tahun
                    </option>

                    <option value="2026">
                        2026
                    </option>

                    <option value="2025">
                        2025
                    </option>

                    <option value="2024">
                        2024
                    </option>

                </select>

            </div>

        </section>



        <!-- RESULT INFO -->
        <div class="result-row">

            <div>

                <strong id="resultCount">
                    6 alumni
                </strong>

                <span>
                    ditemui dalam direktori
                </span>

            </div>


            <button
                class="clear-filter"
                id="clearFilter"
            >
                Tetapkan Semula Tapisan
            </button>

        </div>



        <!-- ALUMNI GRID -->
        <section
            class="alumni-grid"
            id="alumniGrid"
        >

            <!-- DATA JS -->

        </section>



        <!-- EMPTY -->
        <div
            class="empty-state"
            id="emptyState"
        >

            <div class="empty-icon">
                ⌕
            </div>

            <h3>
                Tiada alumni ditemui
            </h3>

            <p>
                Cuba ubah kata carian atau tapisan.
            </p>

        </div></div><?php endif; ?>

            <?php if ($page === 'ojt'): ?>
            <section class="ojt-page">
                <div class="ojt-intro"><span>LATIHAN INDUSTRI</span><h2>Maklumat OJT Alumni</h2><p>Tapis perkongsian pengalaman OJT mengikut negeri dan daerah asal alumni.</p></div>
                <div class="ojt-controls">
                    <label class="ojt-search"><span aria-hidden="true">⌕</span><input id="ojtSearch" type="search" placeholder="Cari nama atau tempat OJT..."></label>
                    <label class="ojt-filter-label" for="stateFilter">Negeri</label>
                    <select id="stateFilter">
                        <option value="all">Semua Negeri</option>
                        <option value="Johor">Johor</option>
                        <option value="Kedah">Kedah</option>
                        <option value="Kelantan">Kelantan</option>
                        <option value="Melaka">Melaka</option>
                        <option value="Negeri Sembilan">Negeri Sembilan</option>
                        <option value="Pahang">Pahang</option>
                        <option value="Perak">Perak</option>
                        <option value="Perlis">Perlis</option>
                        <option value="Pulau Pinang">Pulau Pinang</option>
                        <option value="Sabah">Sabah</option>
                        <option value="Sarawak">Sarawak</option>
                        <option value="Selangor">Selangor</option>
                        <option value="Terengganu">Terengganu</option>
                        <option value="Kuala Lumpur">Kuala Lumpur</option>
                    </select>
                    <label class="ojt-filter-label" for="districtFilter">Daerah</label>
                    <select id="districtFilter" disabled><option value="all">Pilih negeri dahulu</option></select>
                </div>
                <div class="ojt-result-line"><strong id="ojtResultCount">Memuatkan rekod...</strong><button type="button" id="ojtReset">Tetapkan Semula</button></div>
                <div class="ojt-grid" id="ojtGrid"></div>
                <div class="ojt-empty" id="ojtEmpty" hidden><strong>Tiada maklumat OJT ditemui</strong><span>Cuba pilih daerah lain atau ubah carian.</span></div>
            </section>
            <?php endif; ?>

            <footer><p>Sistem Maklumat Alumni © 2026</p><span>Akses Pensyarah</span></footer>
            </div>
        </main>
    </div>

    <!-- PROFILE MODAL -->
    <?php if ($page === 'pensyarah'): ?><div
        class="profile-overlay"
        id="profileOverlay"
    >

        <div class="profile-modal">

            <button
                class="close-profile"
                id="closeProfile"
            >
                ×
            </button>


            <div
                id="profileContent"
            ></div>

        </div>

    </div><?php endif; ?>

    <script>window.ALUMNI_PAGE = <?= json_encode($page) ?>;</script>
    <script src="pensyarah.js?v=3"></script>
    <script src="../ui-motion-reveal.js?v=2" defer></script>
</body>
</html>

