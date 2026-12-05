<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json; charset=utf-8');

$userId = (int)($_SESSION['user_id'] ?? 0);
if (!$userId) { http_response_code(401); echo json_encode(['success' => false, 'message' => 'Sesi log masuk tamat.']); exit; }
if (($_SESSION['user_role'] ?? 'alumni') !== 'alumni') { http_response_code(403); echo json_encode(['success' => false, 'message' => 'Akses tidak dibenarkan.']); exit; }
$file = $_FILES['profile_image'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK) { echo json_encode(['success' => false, 'message' => 'Pilih gambar terlebih dahulu.']); exit; }
if ($file['size'] > 5 * 1024 * 1024) { echo json_encode(['success' => false, 'message' => 'Saiz gambar maksimum 5 MB.']); exit; }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
$types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($types[$mime])) { echo json_encode(['success' => false, 'message' => 'Pilih gambar JPG, PNG atau WEBP.']); exit; }

$dir = __DIR__ . '/uploads/profile-images';
if (!is_dir($dir) && !mkdir($dir, 0755, true)) { echo json_encode(['success' => false, 'message' => 'Folder gambar tidak dapat disediakan.']); exit; }
$name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) { echo json_encode(['success' => false, 'message' => 'Gambar tidak dapat disimpan.']); exit; }
$path = 'uploads/profile-images/' . $name;
$stmt = $conn->prepare('SELECT profile_image_path FROM alumni_info WHERE user_id = ?');
$stmt->bind_param('i', $userId); $stmt->execute();
$oldPath = (string)($stmt->get_result()->fetch_assoc()['profile_image_path'] ?? '');
$stmt = $conn->prepare('UPDATE alumni_info SET profile_image_path = ? WHERE user_id = ?');
$stmt->bind_param('si', $path, $userId);
if (!$stmt->execute()) { @unlink($dir . '/' . $name); echo json_encode(['success' => false, 'message' => 'Gambar tidak dapat dikaitkan dengan profil.']); exit; }
if ($stmt->affected_rows === 0) {
    $check = $conn->prepare('SELECT id FROM alumni_info WHERE user_id = ?');
    $check->bind_param('i', $userId); $check->execute();
    if (!$check->get_result()->fetch_assoc()) {
        $insert = $conn->prepare('INSERT INTO alumni_info (user_id, profile_image_path) VALUES (?, ?)');
        $insert->bind_param('is', $userId, $path);
        if (!$insert->execute()) { @unlink($dir . '/' . $name); echo json_encode(['success' => false, 'message' => 'Profil perlu dilengkapkan dahulu.']); exit; }
    }
}
if (preg_match('#^uploads/profile-images/[a-f0-9]{32}\.(jpg|png|webp)$#', $oldPath)) { $old = __DIR__ . '/' . $oldPath; if (is_file($old)) @unlink($old); }
echo json_encode(['success' => true, 'path' => $path]);
?>
