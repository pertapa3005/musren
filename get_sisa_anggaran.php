<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Akses ditolak, silakan login']);
    exit;
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/budget.php';

$jenis     = $_GET['jenis_usulan'] ?? '';
$perangkat = trim($_GET['perangkat_daerah'] ?? '');
$no_rt     = (int) ($_GET['no_rt'] ?? 0);
$excludeId = (int) ($_GET['exclude_id'] ?? 0);
$role      = $_SESSION['role'] ?? '';
if (in_array($role, ['kelurahan', 'lpmk'], true)) {
    $rw = (int) ($_GET['rw'] ?? 0);
} else {
    $rw = (int) ($_SESSION['rw'] ?? 0);
}

if (!in_array($jenis, ['rt', 'musrenbang'], true) || $perangkat === '' || $rw <= 0) {
    echo json_encode(['ok' => true, 'applies' => false]);
    exit;
}

$info = proposalBudgetRemaining($conn, $jenis, $rw, $no_rt, $perangkat, $excludeId);
if ($info === null) {
    echo json_encode(['ok' => true, 'applies' => false]);
    exit;
}

echo json_encode([
    'ok'       => true,
    'applies'  => true,
    'limit'    => $info['limit'],
    'terpakai' => $info['terpakai'],
    'sisa'     => $info['sisa'],
]);
