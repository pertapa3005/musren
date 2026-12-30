<?php
session_start();

/* ======================
   VALIDASI LOGIN
====================== */
if (
    !isset($_SESSION['login']) ||
    $_SESSION['login'] !== true ||
    !isset($_SESSION['rw'])
) {
    header("Location: login.php");
    exit;
}

$rw = (int) $_SESSION['rw'];

/* ======================
   KONEKSI DATABASE
====================== */
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/deadline.php';
require_once __DIR__ . '/budget.php';
if (proposalsClosed(proposalDeadline($conn))) {
    http_response_code(403);
    exit('Pembuatan usulan sudah ditutup karena melewati deadline. Silakan kembali ke dashboard RW.');
}
if ($conn->connect_error) {
    die("Koneksi database gagal");
}

/* ======================
   AMBIL DATA POST
====================== */
$jenis        = $_POST['jenis_usulan'] ?? '';
$is_nihil     = !empty($_POST['nihil']);
$no_rt        = $_POST['no_rt'] ?? null;
$perangkat    = trim($_POST['perangkat_daerah'] ?? '');
$usulan_id    = (int) ($_POST['usulan_id'] ?? 0);
$volume       = (int) ($_POST['volume'] ?? 0);
$permasalahan = trim($_POST['permasalahan'] ?? '');
$kelompok     = trim($_POST['kelompok_sasaran'] ?? '');
$alamat       = trim($_POST['alamat'] ?? '');

/* ======================
   VALIDASI DASAR
====================== */
if (!in_array($jenis, ['rt', 'musrenbang'], true)) {
    die("Jenis usulan tidak valid");
}

if ($jenis === 'rt' && ($no_rt === null || $no_rt === '' || (int) $no_rt < 1 || (int) $no_rt > 21)) {
    die("No RT wajib diisi untuk RT Berkelas (1-21)");
}

if ($jenis === 'musrenbang' && ($no_rt === null || $no_rt === '' || (int) $no_rt < 0 || (int) $no_rt > 21)) {
    die("No RT wajib diisi untuk Musrenbang (0-21)");
}

if ($is_nihil) {
    /* ======================
       SIMPAN NIHIL
    ====================== */
    $no_rt = (int) $no_rt;
    if ($jenis === 'rt') {
        $stmt = $conn->prepare("SELECT 1 FROM usulan_warga WHERE jenis_usulan = 'rt' AND rw = ? AND no_rt = ? AND is_deleted = 0 LIMIT 1");
        $stmt->bind_param("ii", $rw, $no_rt);
    } else {
        $stmt = $conn->prepare("SELECT 1 FROM usulan_warga WHERE jenis_usulan = 'musrenbang' AND rw = ? AND is_deleted = 0 LIMIT 1");
        $stmt->bind_param("i", $rw);
    }
    $stmt->execute();
    $hasUsulan = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    if ($hasUsulan) {
        http_response_code(422);
        exit("Tidak bisa memilih NIHIL karena RT/RW tersebut sudah memiliki usulan.");
    }
    $stmt = $conn->prepare("
        INSERT INTO usulan_nihil (jenis_usulan, rw, no_rt)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP
    ");
    $stmt->bind_param("sii", $jenis, $rw, $no_rt);
    $stmt->execute();
    $stmt->close();
} else {
if (!$perangkat || !$usulan_id || $volume <= 0) {
    die("Data tidak lengkap");
}

if ($permasalahan === '') {
    die("Permasalahan wajib diisi");
}

/* ======================
   AMBIL HARGA SATUAN
====================== */
$tipe = $jenis === 'rt' ? 'RTB' : 'Musrenbang';
$stmt = $conn->prepare("
    SELECT harga
    FROM usulan_musrenbang
    WHERE id = ? AND tipe = ? AND perangkat_daerah = ?
");
$stmt->bind_param("iss", $usulan_id, $tipe, $perangkat);
$stmt->execute();
$stmt->bind_result($harga_satuan);
$found = $stmt->fetch();
$stmt->close();

if (!$found) {
    http_response_code(422);
    exit('Usulan tidak sesuai jenis atau perangkat daerah');
}

if (!$harga_satuan) {
    die("Harga satuan tidak ditemukan");
}

$subtotal_baru = $harga_satuan * $volume;

/* Batas kumulatif hanya menghitung usulan aktif dalam RW/RT yang sama. */
$budgetError = proposalBudgetError($conn, $jenis, $rw, (int) $no_rt, $perangkat, $subtotal_baru);
if ($budgetError !== null) {
    http_response_code(422);
    exit($budgetError);
}

/* ======================
   SIMPAN DATA UTAMA
====================== */
$stmt = $conn->prepare("
    INSERT INTO usulan_warga
    (jenis_usulan, rw, no_rt, perangkat_daerah, usulan_id,
     permasalahan, volume, subtotal, kelompok_sasaran, alamat)
    VALUES (?,?,?,?,?,?,?,?,?,?)
");

$stmt->bind_param(
    "siisssisss",
    $jenis,
    $rw,
    $no_rt,
    $perangkat,
    $usulan_id,
    $permasalahan,
    $volume,
    $subtotal_baru,
    $kelompok,
    $alamat
);

$stmt->execute();
$usulan_warga_id = $stmt->insert_id;
$stmt->close();

/* ======================
   UPLOAD GAMBAR (OPSIONAL)
====================== */
if (!empty($_FILES['gambar']['name'][0])) {

    if (!is_dir("uploads")) {
        mkdir("uploads", 0777, true);
    }

    foreach ($_FILES['gambar']['tmp_name'] as $i => $tmp) {
        if ($_FILES['gambar']['error'][$i] === UPLOAD_ERR_OK) {

            $ext = pathinfo($_FILES['gambar']['name'][$i], PATHINFO_EXTENSION);
            $nama = uniqid("img_") . "." . $ext;

            move_uploaded_file($tmp, "uploads/" . $nama);

            $g = $conn->prepare("
                INSERT INTO usulan_warga_gambar
                (usulan_warga_id, nama_file)
                VALUES (?,?)
            ");
            $g->bind_param("is", $usulan_warga_id, $nama);
            $g->execute();
            $g->close();
        }
    }
}
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Usulan Berhasil</title>
<style>
body {
    font-family: Arial, sans-serif;
    background:#f3f4f6;
    height:100vh;
    margin:0;
    display:flex;
    align-items:center;
    justify-content:center;
}
.box {
    background:#fff;
    padding:30px;
    border-radius:8px;
    width:420px;
    text-align:center;
    box-shadow:0 10px 25px rgba(0,0,0,0.1);
}
.box h2 { color:#15803d; }
.btn {
    display:inline-block;
    padding:10px 18px;
    margin:6px;
    border-radius:4px;
    text-decoration:none;
    font-weight:bold;
}
.btn-primary { background:#2563eb; color:#fff; }
.btn-secondary { background:#16a34a; color:#fff; }
</style>
</head>
<body>

<div class="box">
    <h2>Usulan Berhasil Disimpan</h2>
    <p>Silakan pilih langkah berikutnya:</p>

    <a href="index.php" class="btn btn-primary">
        🏠 Beranda
    </a>

    <a href="index.php" class="btn btn-primary">
        ➕ Buat Usulan Baru
    </a>

    <a href="preview_cetak.php" class="btn btn-secondary">
        🖨 Preview / Cetak Usulan
    </a>
</div>

</body>
</html>
