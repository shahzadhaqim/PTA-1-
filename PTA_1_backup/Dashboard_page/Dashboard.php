<!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard | PTA</title>
<link rel="stylesheet" href="Dashboard.css?v=turquoise-1">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../ui-motion.css?v=2">
</head>
<body>

    <div class="dashboard-wrap">

        <div class="dashboard-header">
            <span class="eyebrow">SISTEM MAKLUMAT ALUMNI</span>
            <h1>SELAMAT DATANG KE SISTEM PENGURUSAN MAKLUMAT ALUMNI </h1>
        </div>

        <div class="card-grid">

            <a href="../LOGIN_PAGE/login.php?role=admin" class="dash-card">
                <div class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 12a4.25 4.25 0 1 0 0-8.5A4.25 4.25 0 0 0 12 12Zm0 2c-4.2 0-7.5 2.15-7.5 4.8V21h15v-2.2c0-2.65-3.3-4.8-7.5-4.8Z"/></svg></div>
                <h2>Admin</h2>
                <!-- <p>Urus keseluruhan sistem, pengguna dan tetapan</p> -->
                <span class="card-link">Masuk Admin →</span>
            </a>

            <a href="../LOGIN_PAGE/login.php?role=alumni" class="dash-card">
                <div class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 12a4.25 4.25 0 1 0 0-8.5A4.25 4.25 0 0 0 12 12Zm0 2c-4.2 0-7.5 2.15-7.5 4.8V21h15v-2.2c0-2.65-3.3-4.8-7.5-4.8Z"/></svg></div>
                <h2>Alumni</h2>
                <!-- <p>Kemaskini profil dan maklumat kerjaya alumni</p> -->
                <span class="card-link">Masuk Alumni →</span>
            </a>

            <a href="../LOGIN_PAGE/login.php?role=pensyarah" class="dash-card">
                <div class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 12a4.25 4.25 0 1 0 0-8.5A4.25 4.25 0 0 0 12 12Zm0 2c-4.2 0-7.5 2.15-7.5 4.8V21h15v-2.2c0-2.65-3.3-4.8-7.5-4.8Z"/></svg></div>
                <h2>Pensyarah</h2>
                <!-- <p>Semak dan pantau direktori alumni jabatan</p> -->
                <span class="card-link">Masuk Pensyarah →</span>
            </a>

        </div>

    </div>
    <script src="../ui-motion-reveal.js?v=2" defer></script>
</body>
</html>
