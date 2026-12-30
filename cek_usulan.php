<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Akses ditolak, silakan login']);
    exit;
}

require_once __DIR__ . '/koneksi.php';

$jenis = $_GET['jenis_usulan'] ?? '';
$no_rt = (int) ($_GET['no_rt'] ?? 0);
$role  = $_SESSION['role'] ?? '';
if (in_array($role, ['kelurahan', 'lpmk'], true)) {
    $rw = (int) ($_GET['rw'] ?? 0);
} else {
    $rw = (int) ($_SESSION['rw'] ?? 0);
}

if (!in_array($jenis, ['rt', 'musrenbang'], true) || $rw <= 0) {
    echo json_encode(['ok' => true, 'has_usulan' => false]);
    exit;
}

if ($jenis === 'rt') {
    if ($no_rt < 1 || $no_rt > 21) {
        echo json_encode(['ok' => true, 'has_usulan' => false]);
        exit;
    }
    $stmt = $conn->prepare("SELECT 1 FROM usulan_warga WHERE jenis_usulan = 'rt' AND rw = ? AND no_rt = ? AND is_deleted = 0 LIMIT 1");
    $stmt->bind_param('ii', $rw, $no_rt);
} else {
    // Musrenbang dicatat per RW, jadi cukup cek usulan aktif di RW tersebut.
    $stmt = $conn->prepare("SELECT 1 FROM usulan_warga WHERE jenis_usulan = 'musrenbang' AND rw = ? AND is_deleted = 0 LIMIT 1");
    $stmt->bind_param('i', $rw);
}

$stmt->execute();
$has = $stmt->get_result()->num_rows > 0;
$stmt->close();

echo json_encode(['ok' => true, 'has_usulan' => $has]);
