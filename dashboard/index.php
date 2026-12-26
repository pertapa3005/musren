<?php
session_start();
require_once '../koneksi.php';

if (($_SESSION['login'] ?? false) !== true || ($_SESSION['role'] ?? '') !== 'rw' || !isset($_SESSION['rw'])) {
    header("Location: ../login.php");
    exit;
}

$rw = (int) $_SESSION['rw'];

/* =========================
   DATA SUMMARY
========================= */
$q1 = $conn->prepare("SELECT COUNT(*) FROM usulan_warga WHERE is_deleted=0 AND rw=?");
$q1->bind_param("i", $rw);
$q1->execute();
$q1->bind_result($total_usulan);
$q1->fetch();
$q1->close();

$q2 = $conn->prepare("SELECT COALESCE(SUM(subtotal),0) FROM usulan_warga WHERE is_deleted=0 AND rw=?");
$q2->bind_param("i", $rw);
$q2->execute();
$q2->bind_result($total_anggaran);
$q2->fetch();
$q2->close();

$q3 = $conn->prepare("SELECT COUNT(DISTINCT no_rt) FROM usulan_warga WHERE is_deleted=0 AND rw=?");
$q3->bind_param("i", $rw);
$q3->execute();
$q3->bind_result($rt_aktif);
$q3->fetch();
$q3->close();

$q4 = $conn->prepare("SELECT COUNT(DISTINCT perangkat_daerah) FROM usulan_warga WHERE is_deleted=0 AND rw=?");
$q4->bind_param("i", $rw);
$q4->execute();
$q4->bind_result($opd);
$q4->fetch();
$q4->close();

/* =========================
   GRAFIK RT
========================= */
$rt = [];
$rt_jumlah = [];
$res = $conn->prepare("
    SELECT no_rt, COUNT(*) jumlah
    FROM usulan_warga
    WHERE is_deleted=0 AND rw=?
    GROUP BY no_rt
    ORDER BY no_rt
");
$res->bind_param("i", $rw);
$res->execute();
$r = $res->get_result();
while ($d = $r->fetch_assoc()) {
    $rt[] = 'RT '.$d['no_rt'];
    $rt_jumlah[] = $d['jumlah'];
}
$res->close();

/* =========================
   GRAFIK OPD
========================= */
$opd_nama = [];
$opd_jumlah = [];
$res = $conn->prepare("
    SELECT perangkat_daerah, COUNT(*) jumlah
    FROM usulan_warga
    WHERE is_deleted=0 AND rw=?
    GROUP BY perangkat_daerah
");
$res->bind_param("i", $rw);
$res->execute();
$r = $res->get_result();
while ($d = $r->fetch_assoc()) {
    $opd_nama[] = $d['perangkat_daerah'];
    $opd_jumlah[] = $d['jumlah'];
}
$res->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="../favicon.ico?v=2" type="image/x-icon">
    <title>Dashboard Usulan RW <?= $rw ?> | SIMPAN - Sistim Informasi Musrenbang Pandanwangi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">

<div class="container-fluid p-4">
<div class="fs-3 fw-bold text-primary mb-2">SIMPAN</div>

<p class="text-secondary mb-3">SIMPAN - Sistim Informasi Musrenbang Pandanwangi</p>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Dashboard Usulan RW <?= $rw ?></h4>
    <a href="../logout.php" class="btn btn-outline-danger btn-sm">🚪 Logout</a>
</div>
<p class="text-secondary">Usulan Musrenbang dan RT Berkelas untuk RW <?= $rw ?>.</p>
<a href="../index.php" class="btn btn-success mb-4">Buat Usulan</a>
<a href="../preview_cetak.php" class="btn btn-primary mb-4">Preview Cetak</a>

<!-- SUMMARY -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <small>Total Usulan</small>
                <h4><?= $total_usulan ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <small>Total Anggaran</small>
                <h4>Rp <?= number_format($total_anggaran,0,',','.') ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <small>RT Aktif</small>
                <h4><?= $rt_aktif ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <small>Perangkat Daerah</small>
                <h4><?= $opd ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- GRAFIK -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Usulan per RT</h6>
                <canvas id="chartRT"></canvas>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Perangkat Daerah</h6>
                <canvas id="chartOPD"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- TABEL -->
<div class="card shadow-sm">
<div class="card-body">
<h6 class="mb-3">Daftar Usulan</h6>

<div class="table-responsive">
<table class="table table-bordered table-sm table-hover">
<thead class="table-light">
<tr>
    <th>No</th>
    <th>Jenis</th>
    <th>RW</th>
    <th>RT</th>
    <th>Usulan (ID)</th>
    <th>Permasalahan</th>
    <th>Perangkat</th>
    <th>Volume</th>
    <th>Subtotal</th>
    <th>Tanggal</th>
</tr>
</thead>
<tbody>
<?php
$per_page = 10;
$total_halaman = max(1, (int) ceil($total_usulan / $per_page));
$hal = isset($_GET['hal']) ? (int) $_GET['hal'] : 1;
$hal = max(1, min($hal, $total_halaman));
$offset = ($hal - 1) * $per_page;
$pageUrl = function ($p) { return '?hal=' . $p; };
$no = $offset + 1;
$q = $conn->prepare("
    SELECT uw.jenis_usulan, uw.rw, uw.no_rt, uw.usulan_id,
           COALESCE(um.uraian, '-') AS uraian,
           uw.permasalahan, uw.perangkat_daerah,
           uw.volume, uw.subtotal, uw.created_at
    FROM usulan_warga uw
    LEFT JOIN usulan_musrenbang um ON um.id = uw.usulan_id
    WHERE uw.is_deleted=0 AND uw.rw=?
    ORDER BY uw.rw, uw.no_rt, uw.created_at DESC
    LIMIT $per_page OFFSET $offset
");
$q->bind_param("i", $rw);
$q->execute();
$r = $q->get_result();
while ($d = $r->fetch_assoc()):
?>
<tr>
    <td><?= $no++ ?></td>
    <td><?= strtoupper($d['jenis_usulan']) ?></td>
    <td><?= $d['rw'] ?></td>
    <td><?= $d['no_rt'] ?></td>
    <td><?= htmlspecialchars($d['uraian']) ?> <small class="text-muted">(ID: <?= $d['usulan_id'] ?>)</small></td>
    <td><?= htmlspecialchars($d['permasalahan']) ?></td>
    <td><?= htmlspecialchars($d['perangkat_daerah'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
    <td><?= $d['volume'] ?></td>
    <td>Rp <?= number_format($d['subtotal'],0,',','.') ?></td>
    <td><?= date('d-m-Y H:i', strtotime($d['created_at'])) ?></td>
</tr>
<?php endwhile; ?>
<?php if ($no === 1): ?>
<tr><td colspan="10" class="text-center text-secondary py-4">Belum ada usulan untuk RW ini.</td></tr>
<?php endif; ?>
</tbody>
</table>
<?php if ($total_halaman > 1): ?>
<nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3" aria-label="Navigasi halaman daftar usulan">
    <small class="text-muted">Halaman <?= $hal ?> dari <?= $total_halaman ?> (<?= $total_usulan ?> usulan)</small>
    <ul class="pagination pagination-sm mb-0">
        <li class="page-item <?= $hal <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= htmlspecialchars($pageUrl($hal - 1), ENT_QUOTES, 'UTF-8') ?>">Sebelumnya</a>
        </li>
        <?php for ($p = max(1, $hal - 2); $p <= min($total_halaman, $hal + 2); $p++): ?>
        <li class="page-item <?= $p === $hal ? 'active' : '' ?>">
            <a class="page-link" href="<?= htmlspecialchars($pageUrl($p), ENT_QUOTES, 'UTF-8') ?>"><?= $p ?></a>
        </li>
        <?php endfor; ?>
        <li class="page-item <?= $hal >= $total_halaman ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= htmlspecialchars($pageUrl($hal + 1), ENT_QUOTES, 'UTF-8') ?>">Berikutnya</a>
        </li>
    </ul>
</nav>
<?php endif; ?>
</div>

</div>
</div>

</div>

<script>
new Chart(document.getElementById('chartRT'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($rt) ?>,
        datasets: [{
            label: 'Jumlah Usulan',
            data: <?= json_encode($rt_jumlah) ?>
        }]
    }
});

new Chart(document.getElementById('chartOPD'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($opd_nama, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        datasets: [{
            data: <?= json_encode($opd_jumlah) ?>
        }]
    }
});
</script>

</body>
</html>
