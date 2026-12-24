<?php
session_start();
if (($_SESSION['login'] ?? false) !== true || !isset($_SESSION['rw'])) {
    http_response_code(403);
    exit('Akses ditolak');
}
$filename = $_GET['file'] ?? '';
$rw = (int) $_SESSION['rw'];
$pattern = '/\A(?:RT_Berkelas_RW' . $rw . '_RT[0-9]+|Musrenbang_RW_' . $rw . ')_[0-9]{8}_[0-9]{6}_[a-f0-9]{8}\.xlsx\z/';
if (!is_string($filename) || !preg_match($pattern, $filename)) {
    http_response_code(403);
    exit('Akses ditolak');
}
$path = '/home/pertapa/simpan/' . $filename;
if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('File tidak ditemukan');
}
session_write_close();
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
