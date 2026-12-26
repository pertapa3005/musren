<?php
session_start();
header('Content-Type: application/json');

/* ===== CEK LOGIN ===== */
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true ||
    !isset($_SESSION['role']) || !in_array($_SESSION['role'], ['kelurahan', 'lpmk'])) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'msg'=>'Akses ditolak, silakan login']);
    exit;
}

$isAdmin = ($_SESSION['role'] === 'kelurahan');

require_once '../koneksi.php';
require_once __DIR__ . '/../budget.php';
require_once __DIR__ . '/../images.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

/* LPMK hanya boleh GET (read-only) */
if (!$isAdmin && $action !== 'get') {
    http_response_code(403);
    echo json_encode(['ok'=>false,'msg'=>'Anda tidak memiliki akses untuk mengubah data']);
    exit;
}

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
        WHERE uw.id = ? AND uw.is_deleted = 0
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) { echo json_encode(['ok'=>false,'msg'=>'Data tidak ditemukan']); exit; }
    echo json_encode(['ok'=>true, 'data'=>$row, 'gambar'=>getUsulanImages($conn, $id)]);
    exit;
}

/* ===================================================
   CREATE
=================================================== */
if ($action === 'create') {
    $jenis        = $_POST['jenis_usulan'] ?? '';
    $rw           = (int) ($_POST['rw'] ?? 0);
    $no_rt        = (int) ($_POST['no_rt'] ?? 0);
    $perangkat    = trim($_POST['perangkat_daerah'] ?? '');
    $usulan_id    = (int) ($_POST['usulan_id'] ?? 0);
    $permasalahan = trim($_POST['permasalahan'] ?? '');
    $volume       = (int) ($_POST['volume'] ?? 0);
    $kelompok     = trim($_POST['kelompok_sasaran'] ?? '');
    $alamat       = trim($_POST['alamat'] ?? '');

    if (!$jenis || !$rw || !$perangkat || !$usulan_id || $volume <= 0) {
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

    $budgetError = proposalBudgetError($conn, $jenis, $rw, $no_rt, $perangkat, $subtotal);
    if ($budgetError !== null) {
        http_response_code(422);
        echo json_encode(['ok'=>false,'msg'=>$budgetError]);
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO usulan_warga
        (jenis_usulan, rw, no_rt, perangkat_daerah, usulan_id,
         permasalahan, volume, subtotal, kelompok_sasaran, alamat)
        VALUES (?,?,?,?,?,?,?,?,?,?)
    ");
    $stmt->bind_param("siisisiiss", $jenis, $rw, $no_rt, $perangkat,
        $usulan_id, $permasalahan, $volume, $subtotal, $kelompok, $alamat);
    $ok = $stmt->execute();
    $newId = $stmt->insert_id;
    $stmt->close();

    if ($ok) {
        $uploadError = saveUsulanImages($conn, $newId, $_FILES['gambar'] ?? []);
        $msg = $uploadError === null ? 'Usulan berhasil ditambahkan' : 'Usulan berhasil ditambahkan, tetapi gambar gagal: ' . $uploadError;
        echo json_encode(['ok'=>true,'msg'=>$msg,'id'=>$newId]);
    } else {
        echo json_encode(['ok'=>false,'msg'=>'Gagal menyimpan: '.$conn->error]);
    }
    exit;
}

/* ===================================================
   UPDATE
=================================================== */
if ($action === 'update') {
    $id           = (int) ($_POST['id'] ?? 0);
    $jenis        = $_POST['jenis_usulan'] ?? '';
    $rw           = (int) ($_POST['rw'] ?? 0);
    $no_rt        = (int) ($_POST['no_rt'] ?? 0);
    $perangkat    = trim($_POST['perangkat_daerah'] ?? '');
    $usulan_id    = (int) ($_POST['usulan_id'] ?? 0);
    $permasalahan = trim($_POST['permasalahan'] ?? '');
    $volume       = (int) ($_POST['volume'] ?? 0);
    $kelompok     = trim($_POST['kelompok_sasaran'] ?? '');
    $alamat       = trim($_POST['alamat'] ?? '');

    if ($id <= 0 || !$jenis || !$rw || !$perangkat || !$usulan_id || $volume <= 0) {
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
        WHERE id=?
    ");
    $stmt->bind_param("siisisiissi", $jenis, $rw, $no_rt, $perangkat,
        $usulan_id, $permasalahan, $volume, $subtotal, $kelompok, $alamat, $id);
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

/* ===================================================
   DELETE (SOFT DELETE — sembunyikan data)
=================================================== */
if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) { echo json_encode(['ok'=>false,'msg'=>'ID tidak valid']); exit; }

    $stmt = $conn->prepare("UPDATE usulan_warga SET is_deleted = 1 WHERE id = ?");
    $stmt->bind_param("i", $id);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        echo json_encode(['ok'=>true,'msg'=>'Usulan berhasil disembunyikan']);
    } else {
        echo json_encode(['ok'=>false,'msg'=>'Gagal menyembunyikan: '.$conn->error]);
    }
    exit;
}

echo json_encode(['ok'=>false,'msg'=>'Action tidak dikenali']);
