<?php
session_start();
header('Content-Type: application/json');

/* ===== CEK LOGIN RW ===== */
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true ||
    !isset($_SESSION['role']) || $_SESSION['role'] !== 'rw' || !isset($_SESSION['rw'])) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'msg'=>'Akses ditolak, silakan login']);
    exit;
}

$session_rw = (int) $_SESSION['rw'];

require_once '../koneksi.php';
require_once __DIR__ . '/../budget.php';
require_once __DIR__ . '/../images.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

/* ===================================================
   GET single record (untuk form edit)
=================================================== */
if ($action === 'get') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) { echo json_encode(['ok'=>false,'msg'=>'ID tidak valid']); exit; }

    $stmt = $conn->prepare("
        SELECT uw.*, COALESCE(um.uraian,'-') AS uraian
        FROM usulan_warga uw
        LEFT JOIN usulan_musrenbang um ON um.id = uw.usulan_id
        WHERE uw.id = ? AND uw.rw = ? AND uw.is_deleted = 0
    ");
    $stmt->bind_param("ii", $id, $session_rw);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) { echo json_encode(['ok'=>false,'msg'=>'Data tidak ditemukan']); exit; }
    echo json_encode(['ok'=>true, 'data'=>$row, 'gambar'=>getUsulanImages($conn, $id)]);
    exit;
}

/* ===================================================
   UPDATE (hanya usulan milik RW sendiri)
=================================================== */
if ($action === 'update') {
    $id           = (int) ($_POST['id'] ?? 0);
    $jenis        = $_POST['jenis_usulan'] ?? '';
    $rw           = $session_rw;
    $no_rt        = (int) ($_POST['no_rt'] ?? 0);
    $perangkat    = trim($_POST['perangkat_daerah'] ?? '');
    $usulan_id    = (int) ($_POST['usulan_id'] ?? 0);
    $permasalahan = trim($_POST['permasalahan'] ?? '');
    $volume       = (int) ($_POST['volume'] ?? 0);
    $kelompok     = trim($_POST['kelompok_sasaran'] ?? '');
    $alamat       = trim($_POST['alamat'] ?? '');

    if ($id <= 0 || !in_array($jenis, ['rt', 'musrenbang'], true) || !$perangkat || !$usulan_id || $volume <= 0) {
        echo json_encode(['ok'=>false,'msg'=>'Data wajib tidak lengkap']);
        exit;
    }

    if ($jenis === 'rt' && (!isset($_POST['no_rt']) || $_POST['no_rt'] === '' || $no_rt < 1 || $no_rt > 21)) {
        echo json_encode(['ok'=>false,'msg'=>'No RT wajib diisi untuk RT Berkelas (1-21)']);
        exit;
    }
    if ($jenis === 'musrenbang' && (!isset($_POST['no_rt']) || $_POST['no_rt'] === '' || $no_rt < 0 || $no_rt > 21)) {
        echo json_encode(['ok'=>false,'msg'=>'No RT wajib diisi untuk Musrenbang (0-21)']);
        exit;
    }

    /* pastikan data milik RW yang login */
    $stmt = $conn->prepare("SELECT id FROM usulan_warga WHERE id = ? AND rw = ? AND is_deleted = 0");
    $stmt->bind_param("ii", $id, $session_rw);
    $stmt->execute();
    $owned = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$owned) {
        http_response_code(403);
        echo json_encode(['ok'=>false,'msg'=>'Usulan tidak ditemukan atau bukan milik RW ini']);
        exit;
    }

    /* ambil harga satuan */
    $tipe = $jenis === 'rt' ? 'RTB' : 'Musrenbang';
    $stmt = $conn->prepare("SELECT harga FROM usulan_musrenbang WHERE id = ? AND tipe = ? AND perangkat_daerah = ?");
    $stmt->bind_param("iss", $usulan_id, $tipe, $perangkat);
    $stmt->execute();
    $stmt->bind_result($harga_satuan);
    $found = $stmt->fetch();
    $stmt->close();

    if (!$found) {
        http_response_code(422);
        echo json_encode(['ok'=>false,'msg'=>'Usulan tidak sesuai jenis atau perangkat daerah']);
        exit;
    }
    if (!$harga_satuan) {
        echo json_encode(['ok'=>false,'msg'=>'Harga satuan tidak ditemukan']);
        exit;
    }

    $subtotal = $harga_satuan * $volume;

    $budgetError = proposalBudgetError($conn, $jenis, $rw, $no_rt, $perangkat, $subtotal, $id);
    if ($budgetError !== null) {
        http_response_code(422);
        echo json_encode(['ok'=>false,'msg'=>$budgetError]);
        exit;
    }

    $stmt = $conn->prepare("
        UPDATE usulan_warga SET
            jenis_usulan=?, rw=?, no_rt=?, perangkat_daerah=?, usulan_id=?,
            permasalahan=?, volume=?, subtotal=?, kelompok_sasaran=?, alamat=?
        WHERE id=? AND rw=?
    ");
    $stmt->bind_param("siisisiissii", $jenis, $rw, $no_rt, $perangkat,
        $usulan_id, $permasalahan, $volume, $subtotal, $kelompok, $alamat, $id, $session_rw);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        $uploadError = saveUsulanImages($conn, $id, $_FILES['gambar'] ?? []);
        $msg = $uploadError === null ? 'Usulan berhasil diupdate' : 'Usulan berhasil diupdate, tetapi gambar gagal: ' . $uploadError;
        echo json_encode(['ok'=>true,'msg'=>$msg]);
    } else {
        echo json_encode(['ok'=>false,'msg'=>'Gagal update: '.$conn->error]);
    }
    exit;
}

echo json_encode(['ok'=>false,'msg'=>'Action tidak dikenali']);
