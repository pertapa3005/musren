<?php
session_start();
if (($_SESSION['login'] ?? false) !== true || ($_SESSION['role'] ?? '') !== 'kelurahan') {
    http_response_code(403);
    exit('Hanya admin kelurahan yang dapat mengatur deadline.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || !isset($_SESSION['deadline_csrf']) || !hash_equals($_SESSION['deadline_csrf'], $token)) {
    http_response_code(403);
    exit('Sesi formulir tidak valid. Muat ulang dashboard.');
}
$date = $_POST['deadline'] ?? '';
if (!is_string($date)) {
    http_response_code(422);
    exit('Tanggal tidak valid.');
}
$value = '';
if ($date !== '') {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Jakarta'));
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        http_response_code(422);
        exit('Tanggal tidak valid.');
    }
    $value = $parsed->setTime(23, 59, 59)->format('Y-m-d H:i:s');
}
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../deadline.php';
ensureProposalSettings($conn);
$stmt = $conn->prepare("INSERT INTO simpan_settings (setting_key, setting_value) VALUES ('proposal_deadline', ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
$stmt->bind_param('s', $value);
$stmt->execute();
$_SESSION['deadline_saved'] = true;
header('Location: index.php');
exit;
