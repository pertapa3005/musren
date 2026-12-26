<?php
session_start();
require_once '../koneksi.php';

if (($_SESSION['login'] ?? false) !== true || ($_SESSION['role'] ?? '') !== 'rw' || !isset($_SESSION['rw'])) {
    header("Location: ../login.php");
    exit;
}

$rw = (int) $_SESSION['rw'];

/* =========================
   FILTER
========================= */
$jenis     = $_GET['jenis'] ?? 'all'; // all | musrenbang | rt
$filter_rt = (isset($_GET['rt']) && $_GET['rt'] !== '') ? (int) $_GET['rt'] : null;
if (!in_array($jenis, ['all', 'musrenbang', 'rt'], true)) {
    $jenis = 'all';
}

$conditions = ["uw.is_deleted=0", "uw.rw=?"];
$params     = [$rw];
$paramTypes = 'i';

if ($jenis === 'musrenbang') {
    $conditions[] = "uw.jenis_usulan='musrenbang'";
} elseif ($jenis === 'rt') {
    $conditions[] = "uw.jenis_usulan='rt'";
}

if ($filter_rt !== null) {
    $conditions[] = "uw.no_rt=?";
    $params[]     = $filter_rt;
    $paramTypes  .= 'i';
}

$whereClause = "WHERE " . implode(" AND ", $conditions);

$nihilConditions = ["n.rw=?"];
$nihilParams     = [$rw];
$nihilTypes      = 'i';
if ($jenis === 'musrenbang') {
    $nihilConditions[] = "n.jenis_usulan='musrenbang'";
} elseif ($jenis === 'rt') {
    $nihilConditions[] = "n.jenis_usulan='rt'";
}
if ($filter_rt !== null) {
    $nihilConditions[] = "n.no_rt=?";
    $nihilParams[]     = $filter_rt;
    $nihilTypes       .= 'i';
}
$nihilWhere = "WHERE " . implode(" AND ", $nihilConditions);

function execQuery($conn, $sql, $paramTypes, $params) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Query error: " . $conn->error);
    }
    if (!empty($params)) {
        $stmt->bind_param($paramTypes, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result;
}

/* =========================
   DATA DUKUNG FILTER RT
========================= */
$all_rt = [];
$res = execQuery(
    $conn,
    "SELECT no_rt FROM (SELECT no_rt FROM usulan_warga WHERE is_deleted=0 AND rw=? UNION SELECT no_rt FROM usulan_nihil WHERE rw=?) t ORDER BY no_rt",
    'ii', [$rw, $rw]
);
while ($d = $res->fetch_assoc()) {
    $all_rt[] = (int) $d['no_rt'];
}

/* =========================
   DATA SUMMARY
========================= */
$total_usulan_warga = (int) execQuery(
    $conn, "SELECT COUNT(*) total FROM usulan_warga uw $whereClause", $paramTypes, $params
)->fetch_assoc()['total'];
$total_nihil = (int) execQuery(
    $conn, "SELECT COUNT(*) total FROM usulan_nihil n $nihilWhere", $nihilTypes, $nihilParams
)->fetch_assoc()['total'];
$total_usulan = $total_usulan_warga + $total_nihil;

$total_anggaran = (int) execQuery(
    $conn, "SELECT COALESCE(SUM(uw.subtotal),0) total FROM usulan_warga uw $whereClause", $paramTypes, $params
)->fetch_assoc()['total'];

$rt_aktif = (int) execQuery(
    $conn, "SELECT COUNT(DISTINCT uw.no_rt) total FROM usulan_warga uw $whereClause", $paramTypes, $params
)->fetch_assoc()['total'];

$opd = (int) execQuery(
    $conn, "SELECT COUNT(DISTINCT uw.perangkat_daerah) total FROM usulan_warga uw $whereClause", $paramTypes, $params
)->fetch_assoc()['total'];

/* =========================
   GRAFIK RT
========================= */
$rt = [];
$rt_jumlah = [];
$res = execQuery(
    $conn,
    "SELECT uw.no_rt, COUNT(*) jumlah FROM usulan_warga uw $whereClause GROUP BY uw.no_rt ORDER BY uw.no_rt",
    $paramTypes, $params
);
while ($d = $res->fetch_assoc()) {
    $rt[] = 'RT '.$d['no_rt'];
    $rt_jumlah[] = (int) $d['jumlah'];
}

/* =========================
   GRAFIK OPD
========================= */
$opd_nama = [];
$opd_jumlah = [];
$res = execQuery(
    $conn,
    "SELECT uw.perangkat_daerah, COUNT(*) jumlah FROM usulan_warga uw $whereClause GROUP BY uw.perangkat_daerah",
    $paramTypes, $params
);
while ($d = $res->fetch_assoc()) {
    $opd_nama[] = $d['perangkat_daerah'];
    $opd_jumlah[] = (int) $d['jumlah'];
}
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

<!-- FILTER -->
<form method="get" class="row g-2 mb-3">
    <div class="col-md-3">
        <label class="form-label">Jenis Usulan</label>
        <select name="jenis" class="form-select" onchange="this.form.submit()">
            <option value="all" <?= $jenis === 'all' ? 'selected' : '' ?>>Semua</option>
            <option value="musrenbang" <?= $jenis === 'musrenbang' ? 'selected' : '' ?>>Musrenbang</option>
            <option value="rt" <?= $jenis === 'rt' ? 'selected' : '' ?>>RT Berkelas</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">No RT</label>
        <select name="rt" class="form-select" onchange="this.form.submit()">
            <option value="">Semua RT</option>
            <?php foreach ($all_rt as $rtv): ?>
            <option value="<?= $rtv ?>" <?= $filter_rt === $rtv ? 'selected' : '' ?>>
                <?= $rtv === 0 ? 'RT 00 (Lingkup RW)' : 'RT ' . $rtv ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<p class="text-muted mb-3">
    Filter Aktif:
    <strong>
        <?= $jenis === 'all' ? 'SEMUA' : ($jenis === 'rt' ? 'RT BERKELAS' : 'MUSRENBANG') ?>
        <?= $filter_rt !== null ? ' | ' . ($filter_rt === 0 ? 'RT 00 (Lingkup RW)' : 'RT ' . $filter_rt) : '' ?>
    </strong>
</p>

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
$queryParams = $_GET;
unset($queryParams['hal']);
$queryBase = http_build_query($queryParams);
$pageUrl = function ($p) use ($queryBase) {
    return '?' . ($queryBase !== '' ? $queryBase . '&' : '') . 'hal=' . $p;
};
$no = $offset + 1;
$r = execQuery(
    $conn,
    "SELECT * FROM (
        SELECT uw.id AS source_id, 0 AS is_nihil, uw.jenis_usulan, uw.rw, uw.no_rt, uw.usulan_id,
               COALESCE(um.uraian, '-') AS uraian,
               uw.permasalahan, uw.perangkat_daerah,
               uw.volume, uw.subtotal, uw.created_at
        FROM usulan_warga uw
        LEFT JOIN usulan_musrenbang um ON um.id = uw.usulan_id
        $whereClause
        UNION ALL
        SELECT n.id AS source_id, 1 AS is_nihil, n.jenis_usulan, n.rw, n.no_rt, 0 AS usulan_id,
               '-' AS uraian, 'Tidak ada usulan / NIHIL' AS permasalahan, '-' AS perangkat_daerah,
               0 AS volume, 0 AS subtotal, n.created_at
        FROM usulan_nihil n
        $nihilWhere
     ) x
     ORDER BY rw, no_rt, created_at DESC
     LIMIT $per_page OFFSET $offset",
    $paramTypes . $nihilTypes, array_merge($params, $nihilParams)
);
while ($d = $r->fetch_assoc()):
    $isNihil = ((int) $d['is_nihil'] === 1);
?>
<tr>
    <td><?= $no++ ?></td>
    <td><?= strtoupper($d['jenis_usulan']) ?><?= $isNihil ? ' (NIHIL)' : '' ?></td>
    <td><?= $d['rw'] ?></td>
    <td><?= $d['no_rt'] ?></td>
    <td><?php if ($isNihil): ?>-<?php else: ?><?= htmlspecialchars($d['uraian']) ?> <small class="text-muted">(ID: <?= $d['usulan_id'] ?>)</small><?php endif; ?></td>
    <td><?= htmlspecialchars($d['permasalahan']) ?></td>
    <td><?= $isNihil ? '-' : htmlspecialchars($d['perangkat_daerah'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
    <td><?= $isNihil ? '-' : $d['volume'] ?></td>
    <td>Rp <?= number_format($d['subtotal'],0,',','.') ?></td>
    <td><?= date('d-m-Y H:i', strtotime($d['created_at'])) ?></td>
</tr>
<?php endwhile; ?>
<?php if ($no === 1): ?>
<tr><td colspan="10" class="text-center text-secondary py-4">Belum ada usulan untuk filter ini.</td></tr>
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
