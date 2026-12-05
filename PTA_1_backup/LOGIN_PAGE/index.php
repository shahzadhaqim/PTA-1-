<?php
$selectedRole = $_GET['role'] ?? 'alumni';
if (!in_array($selectedRole, ['alumni', 'pensyarah', 'admin'], true)) $selectedRole = 'alumni';
$hasLoginError = ($_GET['error'] ?? '') === 'invalid';
$roleCopy = [
    'admin' => ['Akses penuh', 'Urus rekod dan operasi sistem alumni.'],
    'alumni' => ['Profil peribadi', 'Kemas kini dan lihat maklumat profil anda sendiri.'],
    'pensyarah' => ['Paparan sahaja', 'Semak maklumat alumni mengikut akses pensyarah.'],
];
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#07111f">
    <title>Log Masuk | Sistem Pengurusan Alumni</title>
    <link rel="stylesheet" href="style.css?v=turquoise-1">
</head>
<body data-role="<?= htmlspecialchars($selectedRole, ENT_QUOTES, 'UTF-8') ?>">
    <main>
        <section class="hero-section" id="atas">
            <div class="ambient-orb orb-one" data-parallax="0.025"></div>
            <div class="ambient-orb orb-two" data-parallax="-0.018"></div>
            <div class="ambient-orb orb-three" data-parallax="0.012"></div>
            <div class="glass-shape shape-cube" data-parallax="0.055" aria-hidden="true"><span></span></div>
            <div class="glass-shape shape-ring" data-parallax="-0.04" aria-hidden="true"></div>
            <div class="glass-shape shape-diamond" data-parallax="0.035" aria-hidden="true"></div>

            <div class="hero-layout">
                <div class="hero-copy">
                    <div class="kv-logo-wrap reveal"><img src="assets/kv-betong-logo.png" alt="Logo Kolej Vokasional Betong"></div>

                    <div class="hero-message reveal">
                        <span class="eyebrow"><i></i> RUANG ALUMNI YANG SELAMAT</span>
                        <h1>Sistem Maklumat<br><span>Alumni</span></h1>
                        <p class="hero-tagline">Kami akan menjadikannya lebih baik.</p>
                    </div>

                    <div class="hero-meta reveal">
                        <span class="secure-pill"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 2 16 4.5v4c0 4-2.6 6.5-6 7.5-3.4-1-6-3.5-6-7.5v-4L10 2Zm-2.3 7.6 1.5 1.5 3.2-3.4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg> Akses mengikut peranan</span>
                        <span class="meta-divider"></span>
                        <span>Portal rasmi komuniti alumni</span>
                    </div>
                </div>

                <section class="login-card" id="loginCard" aria-labelledby="loginTitle">
                    <div class="card-spotlight" aria-hidden="true"></div>
                    <div class="card-content">
                        <div class="card-heading">
                            <span class="card-kicker">SELAMAT DATANG</span>
                            <h2 id="loginTitle">Log masuk akaun</h2>
                            <p>Pilih peranan untuk teruskan.</p>
                        </div>

                        <div class="role-selector" role="tablist" aria-label="Pilih peranan akaun" style="--role-index: <?= array_search($selectedRole, ['admin','alumni','pensyarah'], true) ?>">
                            <span class="role-indicator" aria-hidden="true"></span>
                            <button type="button" class="role-tab" role="tab" data-role="admin" aria-selected="<?= $selectedRole === 'admin' ? 'true' : 'false' ?>">Admin</button>
                            <button type="button" class="role-tab" role="tab" data-role="alumni" aria-selected="<?= $selectedRole === 'alumni' ? 'true' : 'false' ?>">Alumni</button>
                            <button type="button" class="role-tab" role="tab" data-role="pensyarah" aria-selected="<?= $selectedRole === 'pensyarah' ? 'true' : 'false' ?>">Pensyarah</button>
                        </div>
                        <p class="role-description" id="roleDescription" aria-live="polite"><strong><?= htmlspecialchars($roleCopy[$selectedRole][0], ENT_QUOTES, 'UTF-8') ?></strong><span><?= htmlspecialchars($roleCopy[$selectedRole][1], ENT_QUOTES, 'UTF-8') ?></span></p>

                        <form class="auth-form login-form <?= $hasLoginError ? 'has-error' : '' ?>" id="loginForm" action="Log.php" method="POST" novalidate>
                            <input type="hidden" name="role" id="selectedRole" value="<?= htmlspecialchars($selectedRole, ENT_QUOTES, 'UTF-8') ?>">
                            <label class="field-label" for="identifier">ID pengguna / emel</label>
                            <div class="input-wrap">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8c.5-3.7 2.9-5.5 7-5.5s6.5 1.8 7 5.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                <input id="identifier" name="identifier" type="text" placeholder="Emel, nombor IC atau ID pengguna" autocomplete="off" required>
                            </div>

                            <div class="pin-label-row"><label class="field-label" for="pin-1">PIN privasi</label><span>4 digit terakhir IC</span></div>
                            <div class="pin-entry-row">
                                <div class="pin-group" id="pinGroup" aria-label="Masukkan PIN empat digit">
                                    <?php for ($digit = 1; $digit <= 4; $digit++): ?>
                                        <input class="pin-input" id="pin-<?= $digit ?>" type="password" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="off" aria-label="Digit PIN <?= $digit ?>" required>
                                    <?php endfor; ?>
                                </div>
                                <button type="button" class="visibility-toggle" id="togglePinVisibility" aria-label="Paparkan PIN" aria-pressed="false">
                                    <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="2.6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
                                    <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10 10 0 0 1 12 6c6.2 0 9.5 6 9.5 6a15 15 0 0 1-3 3.7M6.1 6.5C3.8 8.1 2.5 12 2.5 12s3.3 6 9.5 6c1 0 1.9-.2 2.7-.4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                </button>
                            </div>
                            <input type="hidden" name="password" id="pinValue" value="">
                            <p class="form-error" id="formError" role="alert" <?= $hasLoginError ? '' : 'hidden' ?>>Maklumat log masuk tidak sepadan. Semak ID dan PIN anda.</p>

                            <button type="submit" class="submit-button"><span>Log Masuk</span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                        </form>

                        <div class="signup-view" id="signupView" hidden>
                            <form class="auth-form" action="register.php" method="POST">
                                <label class="field-label" for="signup-name">Nama penuh</label>
                                <div class="input-wrap"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8c.5-3.7 2.9-5.5 7-5.5s6.5 1.8 7 5.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg><input id="signup-name" name="name" placeholder="Nama seperti dalam IC" required></div>
                                <label class="field-label" for="signup-email">Emel</label><div class="input-wrap"><input id="signup-email" type="email" name="email" placeholder="nama@emel.com" autocomplete="email" required></div>
                                <label class="field-label" for="signup-ic">Nombor IC</label><div class="input-wrap"><input id="signup-ic" name="no_ic" placeholder="XXXXXX-XX-XXXX" required></div>
                                <p class="signup-note">Kata laluan awal ialah empat digit terakhir nombor IC.</p>
                                <button type="submit" class="submit-button"><span>Daftar sebagai Alumni</span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                            </form>
                        </div>

                        <div class="card-footer"><span id="signupPrompt">Belum ada akaun Alumni?</span><button type="button" class="text-button" id="signupToggle">Daftar akaun</button><a class="staff-link" href="register_staff.php">Daftar akaun staf</a></div>
                    </div>
                </section>
            </div>

            <a class="scroll-cue" href="#akses" aria-label="Skrol untuk info akses dan privasi"><span class="scroll-mouse"><i></i></span><span>Skrol untuk info akses &amp; privasi</span><span class="scroll-arrow">↓</span></a>
        </section>

        <section class="story-section" id="akses">
            <div class="story-glow" aria-hidden="true"></div>
            <div class="story-wrap">
                <header class="story-heading reveal">
                    <span class="eyebrow"><i></i> PRIVASI DIDAHULUKAN</span>
                    <h2>Akses yang tepat.<br><span>Maklumat lebih terjaga.</span></h2>
                    <p>Lapisan ringkas untuk bantu memastikan setiap akaun melihat maklumat mengikut peranannya.</p>
                </header>

                <article class="privacy-panel reveal">
                    <div class="privacy-art" aria-hidden="true">
                        <div class="privacy-orbit orbit-a"></div><div class="privacy-orbit orbit-b"></div>
                        <div class="privacy-shield"><svg viewBox="0 0 80 88"><path d="M40 5 68 16v20c0 20-12 35-28 43C24 71 12 56 12 36V16L40 5Z"/><path d="m28 42 8 8 17-18"/></svg></div>
                        <span class="art-dot dot-a"></span><span class="art-dot dot-b"></span><span class="art-dot dot-c"></span>
                    </div>
                    <div class="privacy-copy">
                        <span class="section-index">01 / PIN &amp; PERLINDUNGAN</span>
                        <h3>Pengesahan ringkas.<br><span>Akses mengikut akaun.</span></h3>
                        <p>Masuk menggunakan ID pengguna atau emel bersama PIN empat digit. Setiap peranan mempunyai had akses tersendiri untuk menjaga rekod alumni.</p>
                        <div class="privacy-tags"><span><i></i> PIN bertopeng</span><span><i></i> Kawalan peranan</span><span><i></i> Sesi peribadi</span></div>
                    </div>
                </article>

                <div class="access-heading reveal"><div><span class="section-index">02 / PERANAN &amp; AKSES</span><h3>Ruang berbeza, tujuan yang jelas.</h3></div><p>Setiap peranan dipadankan dengan fungsi yang diperlukan.</p></div>
                <div class="access-grid">
                    <article class="access-card reveal" style="--card-delay:0ms"><span class="access-number">01</span><span class="access-icon admin-icon"><svg viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5.3-3.2 8.7-8 10-4.8-1.3-8-4.7-8-10V6l8-3Zm0 5v8m-4-4h8" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span><h4>Admin</h4><p>Akses pengurusan untuk rekod dan operasi sistem.</p><span class="access-label">PENGURUSAN</span></article>
                    <article class="access-card reveal" style="--card-delay:120ms"><span class="access-number">02</span><span class="access-icon alumni-icon"><svg viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8c.5-3.7 2.9-5.5 7-5.5s6.5 1.8 7 5.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span><h4>Alumni</h4><p>Lihat dan kemas kini maklumat profil sendiri.</p><span class="access-label">PROFIL SENDIRI</span></article>
                    <article class="access-card reveal" style="--card-delay:240ms"><span class="access-number">03</span><span class="access-icon lecturer-icon"><svg viewBox="0 0 24 24"><path d="M3 5h18v12H3zM8 21h8m-4-4v4m-5-9 3-3 2 2 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span><h4>Pensyarah</h4><p>Semak paparan maklumat alumni mengikut akses diberi.</p><span class="access-label">PAPARAN SAHAJA</span></article>
                </div>
                <footer class="story-footer"><a href="#atas" class="back-top">↑ <span>Kembali ke log masuk</span></a><span>SISTEM PENGURUSAN ALUMNI · PTA</span></footer>
            </div>
        </section>
    </main>
    <script src="script.js?v=5" defer></script>
</body>
</html>
