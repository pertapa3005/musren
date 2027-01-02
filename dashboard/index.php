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
   RT TANPA USULAN (NIHIL)
========================= */
$rt_tanpa_usulan = [];
$tanpaConditions = ["n.rw=?", "n.no_rt BETWEEN 1 AND 21"];
$tanpaParams     = [$rw];
$tanpaTypes      = 'i';
if ($jenis === 'musrenbang' || $jenis === 'rt') {
    $tanpaConditions[] = "n.jenis_usulan=?";
    $tanpaParams[]     = $jenis;
    $tanpaTypes       .= 's';
}
if ($filter_rt !== null) {
    $tanpaConditions[] = "n.no_rt=?";
    $tanpaParams[]     = $filter_rt;
    $tanpaTypes       .= 'i';
}
$res = execQuery(
    $conn,
    "SELECT DISTINCT n.rw, n.no_rt
     FROM usulan_nihil n
     WHERE " . implode(" AND ", $tanpaConditions) . "
       AND NOT EXISTS (
           SELECT 1 FROM usulan_warga uw2
           WHERE uw2.rw=n.rw AND uw2.no_rt=n.no_rt
             AND uw2.jenis_usulan=n.jenis_usulan AND uw2.is_deleted=0
       )
     ORDER BY n.rw, n.no_rt",
    $tanpaTypes, $tanpaParams
);
while ($d = $res->fetch_assoc()) {
    $rt_tanpa_usulan[] = ['rw' => (int) $d['rw'], 'no_rt' => (int) $d['no_rt']];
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

/* =========================
   DATA DUKUNG FORM EDIT
========================= */
$all_usulan = [];
$q = $conn->query("SELECT id, uraian, perangkat_daerah, harga, tipe FROM usulan_musrenbang ORDER BY id ASC");
while ($r = $q->fetch_assoc()) $all_usulan[] = $r;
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
<a href="../index.php" class="btn btn-outline-primary mb-4">🏠 Beranda</a>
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

<!-- RT TANPA USULAN -->
<div class="card shadow-sm border-warning mb-4">
    <div class="card-body">
        <h6 class="mb-1">RT Tanpa Usulan <span class="badge bg-warning text-dark"><?= count($rt_tanpa_usulan) ?> RT</span></h6>
        <?php if (empty($rt_tanpa_usulan)): ?>
        <p class="text-muted mb-0">Tidak ada RT tanpa usulan.</p>
        <?php else: ?>
        <div class="d-flex flex-wrap gap-2 mt-2">
            <?php foreach ($rt_tanpa_usulan as $t): ?>
            <span class="badge bg-warning text-dark">RW <?= $t['rw'] ?> RT <?= $t['no_rt'] ?></span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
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
    <th class="text-center" style="width:80px">Aksi</th>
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
               '-' AS uraian, 'NIHIL' AS permasalahan, '-' AS perangkat_daerah,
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
    <td><?= $isNihil ? 'NIHIL' : ($d['jenis_usulan'] === 'rt' ? 'RT Berkelas' : 'Musrenbang') ?></td>
    <td><?= $d['rw'] ?></td>
    <td><?= $d['no_rt'] ?></td>
    <td><?php if ($isNihil): ?>-<?php else: ?><?= htmlspecialchars($d['uraian']) ?> <small class="text-muted">(ID: <?= $d['usulan_id'] ?>)</small><?php endif; ?></td>
    <td><?= htmlspecialchars($d['permasalahan']) ?></td>
    <td><?= $isNihil ? '-' : htmlspecialchars($d['perangkat_daerah'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
    <td><?= $isNihil ? '-' : $d['volume'] ?></td>
    <td>Rp <?= number_format($d['subtotal'],0,',','.') ?></td>
    <td><?= date('d-m-Y H:i', strtotime($d['created_at'])) ?></td>
    <td class="text-center">
        <?php if (!$isNihil): ?>
        <button class="btn btn-warning btn-sm" onclick="openModal('edit', <?= $d['source_id'] ?>)" title="Edit">✏️</button>
        <?php else: ?>-
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>
<?php if ($no === 1): ?>
<tr><td colspan="11" class="text-center text-secondary py-4">Belum ada usulan untuk filter ini.</td></tr>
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

<!-- MODAL EDIT USULAN -->
<div class="modal fade" id="crudModal" tabindex="-1" aria-hidden="true">
<div class="modal-dialog modal-lg">
<div class="modal-content">
    <div class="modal-header">
        <h5 class="modal-title">Edit Usulan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <form id="crudForm" data-rw="<?= (int) $rw ?>" enctype="multipart/form-data" onsubmit="return submitForm(event)">
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id" id="formId">
    <div class="modal-body">
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">Jenis Usulan <span class="text-danger">*</span></label>
                <select name="jenis_usulan" id="f_jenis" class="form-select" required onchange="toggleRtField()">
                    <option value="">-- Pilih --</option>
                    <option value="rt">RT Berkelas</option>
                    <option value="musrenbang">Musrenbang</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">RW</label>
                <input type="text" class="form-control" value="RW <?= $rw ?>" readonly>
            </div>
            <div class="col-md-4" id="div_rt">
                <label class="form-label">No RT <span class="text-danger">*</span></label>
                <input type="number" name="no_rt" id="f_no_rt" class="form-control" min="0" max="21" value="0" oninput="refreshSisaAnggaran()">
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">Perangkat Daerah <span class="text-danger">*</span></label>
                <select name="perangkat_daerah" id="f_perangkat" class="form-select" required onchange="loadUraian(); refreshSisaAnggaran()">
                    <option value="">-- Pilih --</option>
                </select>
                <div class="form-text" id="f_sisa_anggaran"></div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Uraian / Usulan <span class="text-danger">*</span></label>
                <select name="usulan_id" id="f_usulan_id" class="form-select" required onchange="fillHarga()">
                    <option value="">-- Pilih Perangkat Dahulu --</option>
                </select>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">Volume <span class="text-danger">*</span></label>
                <input type="number" name="volume" id="f_volume" class="form-control" min="1" required oninput="hitungSubtotal()">
            </div>
            <div class="col-md-4">
                <label class="form-label">Harga Satuan</label>
                <input type="text" id="f_harga_display" class="form-control" readonly placeholder="—">
            </div>
            <div class="col-md-4">
                <label class="form-label">Subtotal</label>
                <input type="text" id="f_subtotal_display" class="form-control" readonly placeholder="Rp 0">
                <div class="form-text" id="f_proyeksi_sisa"></div>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Permasalahan <span class="text-danger">*</span></label>
            <textarea name="permasalahan" id="f_permasalahan" class="form-control" rows="3" required></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Kelompok Sasaran</label>
            <textarea name="kelompok_sasaran" id="f_kelompok" class="form-control" rows="2"></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Alamat Lokasi</label>
            <textarea name="alamat" id="f_alamat" class="form-control" rows="2"></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Upload Gambar</label>
            <input type="file" name="gambar[]" id="f_gambar" class="form-control" accept="image/*" multiple>
            <div class="form-text">Boleh lebih dari satu. Format JPG, PNG, GIF, atau WEBP. Maks 5 MB per gambar.</div>
            <div id="f_gambar_existing" class="d-flex flex-wrap gap-2 mt-2"></div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary" id="btnSubmit">💾 Update</button>
    </div>
    </form>
</div>
</div>
</div>

<!-- TOAST -->
<div id="toast" class="position-fixed top-0 end-0 p-3" style="z-index:9999;display:none">
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <span id="toastText"></span>
        <button type="button" class="btn-close" onclick="document.getElementById('toast').style.display='none'"></button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const allUraian = <?= json_encode($all_usulan) ?>;
let crudModal;

document.addEventListener('DOMContentLoaded', function() {
    crudModal = new bootstrap.Modal(document.getElementById('crudModal'));
});

function showToast(msg, isError) {
    const el = document.getElementById('toast');
    const box = el.querySelector('.alert');
    box.className = 'alert alert-' + (isError ? 'danger' : 'success') + ' alert-dismissible fade show';
    document.getElementById('toastText').textContent = msg;
    el.style.display = 'block';
    setTimeout(() => el.style.display = 'none', 4000);
}

function renderExistingImages(list) {
    const box = document.getElementById('f_gambar_existing');
    box.innerHTML = '';
    (list || []).forEach(g => {
        const img = document.createElement('img');
        img.src = '../uploads/' + encodeURIComponent(g.nama_file);
        img.width = 80;
        img.height = 80;
        img.style.objectFit = 'cover';
        img.className = 'rounded border';
        box.appendChild(img);
    });
}

function toggleRtField() {
    const jenis = document.getElementById('f_jenis').value;
    const noRt = document.getElementById('f_no_rt');
    noRt.min = (jenis === 'rt') ? '1' : '0';
    if (jenis === 'rt' && noRt.value === '0') noRt.value = '1';
    if (jenis === 'musrenbang' && noRt.value === '') noRt.value = '0';
    const tipe = jenis === 'rt' ? 'RTB' : 'Musrenbang';
    const perangkat = document.getElementById('f_perangkat');
    perangkat.innerHTML = '<option value="">-- Pilih --</option>';
    const opds = [...new Set(allUraian.filter(u => u.tipe === tipe).map(u => u.perangkat_daerah))];
    opds.filter(Boolean).sort().forEach(opd => {
        const option = document.createElement('option');
        option.value = opd;
        option.textContent = opd;
        perangkat.appendChild(option);
    });
    loadUraian();
    refreshSisaAnggaran();
}

let currentSisa = null;

function refreshSisaAnggaran() {
    const box = document.getElementById('f_sisa_anggaran');
    if (!box) return;
    box.textContent = '';
    currentSisa = null;
    updateProyeksi();
    if (typeof fetch !== 'function' || typeof Intl === 'undefined') return;
    const jenis = document.getElementById('f_jenis').value;
    const perangkat = document.getElementById('f_perangkat').value;
    const noRt = document.getElementById('f_no_rt').value || 0;
    if (!jenis || !perangkat) return;
    const exclude = document.getElementById('formId').value || 0;
    const rw = document.getElementById('crudForm').dataset.rw || 0;
    fetch('../get_sisa_anggaran.php?jenis_usulan=' + encodeURIComponent(jenis)
        + '&perangkat_daerah=' + encodeURIComponent(perangkat)
        + '&rw=' + encodeURIComponent(rw)
        + '&no_rt=' + encodeURIComponent(noRt)
        + '&exclude_id=' + encodeURIComponent(exclude))
        .then(r => r.json())
        .then(d => {
            if (!d || !d.applies) return;
            const fmt = v => 'Rp ' + new Intl.NumberFormat('id-ID').format(v);
            if (jenis === 'rt') {
                box.innerHTML = '<i class="fas fa-wallet"></i> Sisa anggaran untuk RT Berkelas adalah <strong>' + fmt(d.sisa) + '</strong>';
            } else {
                box.innerHTML = '<i class="fas fa-wallet"></i> Sisa anggaran ' + perangkat + ': <strong>' + fmt(d.sisa) + '</strong> dari ' + fmt(d.limit);
            }
            currentSisa = d.sisa;
            updateProyeksi();
        })
        .catch(() => {});
}

function loadUraian() {
    const perangkat = document.getElementById('f_perangkat').value;
    const sel = document.getElementById('f_usulan_id');
    const tipe = document.getElementById('f_jenis').value === 'rt' ? 'RTB' : 'Musrenbang';
    const filtered = allUraian.filter(u => u.perangkat_daerah === perangkat && u.tipe === tipe);
    sel.innerHTML = '<option value="">-- Pilih Uraian --</option>';
    filtered.forEach(u => {
        const opt = document.createElement('option');
        opt.value = u.id;
        opt.textContent = u.uraian;
        opt.dataset.harga = u.harga;
        sel.appendChild(opt);
    });
    document.getElementById('f_harga_display').value = '';
    document.getElementById('f_subtotal_display').value = '';
}

function fillHarga() {
    const sel = document.getElementById('f_usulan_id');
    const opt = sel.options[sel.selectedIndex];
    const harga = opt.dataset.harga || 0;
    document.getElementById('f_harga_display').value = harga ? 'Rp ' + Number(harga).toLocaleString('id-ID') : '—';
    hitungSubtotal();
}

function hitungSubtotal() {
    const sel = document.getElementById('f_usulan_id');
    const opt = sel.options[sel.selectedIndex];
    const harga = parseInt(opt.dataset.harga) || 0;
    const vol = parseInt(document.getElementById('f_volume').value) || 0;
    const sub = harga * vol;
    document.getElementById('f_subtotal_display').value = sub ? 'Rp ' + sub.toLocaleString('id-ID') : 'Rp 0';
    updateProyeksi();
}

function updateProyeksi() {
    const box = document.getElementById('f_proyeksi_sisa');
    if (!box) return;
    const sel = document.getElementById('f_usulan_id');
    const opt = sel.options ? sel.options[sel.selectedIndex] : null;
    const harga = opt ? (parseInt(opt.dataset.harga) || 0) : 0;
    const vol = parseInt(document.getElementById('f_volume').value) || 0;
    const sub = harga * vol;
    if (currentSisa === null || !sub || typeof Intl === 'undefined') {
        box.textContent = '';
        return;
    }
    const sisa = currentSisa - sub;
    const fmt = v => (v < 0 ? '-Rp ' : 'Rp ') + new Intl.NumberFormat('id-ID').format(Math.abs(v));
    box.textContent = 'Sisa biaya proyeksi: ' + fmt(sisa);
}

function openModal(mode, id) {
    document.getElementById('crudForm').reset();
    document.getElementById('formId').value = '';
    document.getElementById('f_harga_display').value = '';
    document.getElementById('f_subtotal_display').value = '';
    renderExistingImages([]);
    if (mode === 'edit' && id) {
        fetch('crud.php?action=get&id=' + id)
            .then(r => r.json())
            .then(j => {
                if (!j.ok) { showToast(j.msg, true); return; }
                const d = j.data;
                renderExistingImages(j.gambar);
                document.getElementById('formId').value = d.id;
                document.getElementById('f_jenis').value = d.jenis_usulan;
                toggleRtField();
                document.getElementById('f_no_rt').value = d.no_rt;
                document.getElementById('f_perangkat').value = d.perangkat_daerah;
                loadUraian();
                setTimeout(() => {
                    document.getElementById('f_usulan_id').value = d.usulan_id;
                    fillHarga();
                    refreshSisaAnggaran();
                }, 50);
                document.getElementById('f_volume').value = d.volume;
                document.getElementById('f_permasalahan').value = d.permasalahan;
                document.getElementById('f_kelompok').value = d.kelompok_sasaran || '';
                document.getElementById('f_alamat').value = d.alamat || '';
                hitungSubtotal();
            });
    }
    crudModal.show();
}

function submitForm(e) {
    e.preventDefault();
    const form = document.getElementById('crudForm');
    const fd = new FormData(form);
    const btn = document.getElementById('btnSubmit');
    btn.disabled = true;
    btn.textContent = '⏳ Menyimpan...';
    fetch('crud.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(j => {
            btn.disabled = false;
            btn.textContent = '💾 Update';
            if (j.ok) {
                showToast(j.msg, false);
                crudModal.hide();
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(j.msg, true);
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.textContent = '💾 Update';
            showToast('Terjadi kesalahan jaringan', true);
        });
    return false;
}
</script>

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
