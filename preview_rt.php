<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['login'], $_SESSION['rw'])) {
    header("Location: login.php");
    exit;
}

$rw = (int) $_SESSION['rw'];
$rt = isset($_GET['rt']) ? (int) $_GET['rt'] : 0;
if ($rt <= 0) {
    die('RT tidak valid');
}

$sql = "
SELECT u.*, m.uraian, (u.volume * m.harga) AS biaya_kamus
FROM usulan_warga u
LEFT JOIN usulan_musrenbang m ON m.id = u.usulan_id
WHERE u.jenis_usulan = 'rt'
  AND u.is_deleted = 0 AND u.rw = ? AND u.no_rt = ?
ORDER BY u.id ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $rw, $rt);
$stmt->execute();
$res = $stmt->get_result();

$nihil = ($res->num_rows === 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Preview RT Berkelas</title>
<style>
body { font-family: Arial, sans-serif; background:#f3f4f6; }
.box { max-width:1200px; margin:40px auto; background:#fff; padding:24px; border-radius:8px; }
table { width:100%; border-collapse:collapse; margin-top:16px; }
th,td { border:1px solid #ccc; padding:8px; font-size:14px; }
th { background:#e5e7eb; }
.badge { padding:4px 8px; border-radius:4px; font-size:12px; font-weight:bold; }
.badge-opd { background:#dcfce7; color:#166534; }
.badge-warn { background:#fee2e2; color:#991b1b; }
.btn { padding:10px 14px; border:none; border-radius:4px; font-weight:bold; cursor:pointer; }
.btn-export { background:#16a34a; color:#fff; }
.btn-back { background:#6b7280; color:#fff; text-decoration:none; display:inline-block; }
</style>
</head>
<body>

<div class="box">
<h2>Preview Usulan RT Berkelas — Form 1.3</h2>
<p>Seluruh usulan RT berkelas direkap dalam satu formulir (Lampiran Berita Acara Rembug RT).</p>
<p><b>RW <?= $rw ?> / RT <?= sprintf('%02d', $rt) ?></b></p>

<table>
<thead>
<tr>
    <th>No</th>
    <th>Permasalahan</th>
    <th>Usulan</th>
    <th>Lokasi</th>
    <th>Volume</th>
    <th>Anggaran</th>
    <th>Perangkat Daerah</th>
    <th>Sheet</th>
    <th>Status</th>
</tr>
</thead>
<tbody>
<?php
$no = 1;
$invalid = 0;

if ($nihil): ?>
<tr>
    <td>1</td>
    <td>NIHIL</td>
    <td>Tidak ada usulan</td>
    <td>-</td>
    <td>-</td>
    <td>0</td>
    <td>-</td>
    <td><span class="badge badge-opd">Form 1.3</span></td>
    <td><span class="badge badge-opd">Lengkap (NIHIL)</span></td>
</tr>
<?php endif; ?>
<?php while ($r = $res->fetch_assoc()) {
    $sheet = 'Form 1.3';
    $badgeSheet = 'badge-opd';

    $error = [];
    if (empty($r['permasalahan'])) $error[] = 'Permasalahan';
    if (empty($r['usulan_id']) || empty($r['uraian'])) $error[] = 'Usulan';
    if (empty($r['alamat']))       $error[] = 'Lokasi';
    if (empty($r['volume']))       $error[] = 'Volume';
    if (empty($r['biaya_kamus']))  $error[] = 'Anggaran';

    if ($error) {
        $status = 'Kurang: '.implode(', ', $error);
        $badgeStatus = 'badge-warn';
        $invalid++;
    } else {
        $status = 'Lengkap';
        $badgeStatus = 'badge-opd';
    }
?>
<tr>
    <td><?= $no ?></td>
    <td><?= htmlspecialchars($r['permasalahan']) ?></td>
    <td><?= htmlspecialchars($r['uraian'] ?? '-') ?></td>
    <td><?= htmlspecialchars($r['alamat']) ?></td>
    <td><?= htmlspecialchars($r['volume']) ?></td>
    <td><?= number_format((float)$r['biaya_kamus'],0,',','.') ?></td>
    <td><?= htmlspecialchars($r['perangkat_daerah'] ?: '-') ?></td>
    <td><span class="badge <?= $badgeSheet ?>"><?= $sheet ?></span></td>
    <td><span class="badge <?= $badgeStatus ?>"><?= $status ?></span></td>
</tr>
<?php
    $no++;
}
?>
</tbody>
</table>

<br>

<?php if ($invalid > 0): ?>
<p style="color:#b91c1c;font-weight:bold">
⚠ Terdapat <?= $invalid ?> usulan yang datanya belum lengkap.
Silakan perbaiki sebelum export.
</p>
<?php else: ?>
<form action="export_excel.php" method="get" target="_blank">
    <input type="hidden" name="rt" value="<?= $rt ?>">
    <button type="submit" class="btn btn-export">Export Excel RT Berkelas — Form 1.3</button>
</form>
<?php endif; ?>

<br>
<a href="preview_cetak.php" class="btn btn-back">← Kembali</a>
<a href="index.php" class="btn btn-back">🏠 Beranda</a>
</div>
</body>
</html>
