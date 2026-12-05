<?php
$msg = isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : "Maklumat yang dimasukkan tidak sah.";
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ralat Maklumat - PTA</title>
    <link rel="stylesheet" href="error.css?v=turquoise-1">
    <link rel="stylesheet" href="../ui-motion.css?v=2">
</head>
<body>
    <div class="error-card">
        <div class="error-icon">⚠️</div>
        <h1>Ralat Maklumat</h1>
        <p><?php echo $msg; ?></p>
        <a href="login.php">Kembali & Cuba Lagi</a>
    </div>
    <script src="../ui-motion-reveal.js?v=2" defer></script>
</body>
</html>
