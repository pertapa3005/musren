<?php
session_start();

/* ===== CEK LOGIN ===== */
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true ||
    !isset($_SESSION['role']) || !in_array($_SESSION['role'], ['kelurahan', 'lpmk'])) {
    header("Location: ../login.php");
    exit;
}

$isAdmin = ($_SESSION['role'] === 'kelurahan');

require_once '../koneksi.php';
require_once __DIR__ . '/../deadline.php';
$proposalDeadline = proposalDeadline($conn);
$proposalClosed = proposalsClosed($proposalDeadline);
if ($isAdmin && !isset($_SESSION['deadline_csrf'])) {
    $_SESSION['deadline_csrf'] = bin2hex(random_bytes(32));
}

/* ===============================
   FILTER INPUT
================================ */
$jenis      = $_GET['jenis'] ?? 'all'; // all | musrenbang | rt
$filter_rw  = (isset($_GET['rw']) && $_GET['rw'] !== '') ? (int)$_GET['rw'] : null;
$filter_rt  = (isset($_GET['rt']) && $_GET['rt'] !== '') ? (int)$_GET['rt'] : null;
$filter_opd = $_GET['opd'] ?? '';
$per_page   = 10;
$hal        = isset($_GET['hal']) ? max(1, (int)$_GET['hal']) : 1;

/* ===============================
   BUILD PARAMETERISED WHERE
================================ */
$conditions = [];
$params     = [];
$paramTypes = '';

/* filter jenis usulan (whitelist — aman tanpa parameter) */
if ($jenis === 'musrenbang') {
    $conditions[] = "uw.jenis_usulan='musrenbang'";
} elseif ($jenis === 'rt') {
    $conditions[] = "uw.jenis_usulan='rt'";
}

/* filter RW */
if ($filter_rw) {
    $conditions[] = "uw.rw = ?";
    $params[]     = $filter_rw;
    $paramTypes  .= 'i';
}

/* filter RT (0 = level RW) */
if ($filter_rt !== null) {
    $conditions[] = "uw.no_rt = ?";
    $params[]     = $filter_rt;
    $paramTypes  .= 'i';
}

/* filter Perangkat Daerah */
if ($filter_opd !== '') {
    $conditions[] = "uw.perangkat_daerah = ?";
    $params[]     = $filter_opd;
    $paramTypes  .= 's';
}

$whereClause = "WHERE 1=1 AND uw.is_deleted = 0";
if (!empty($conditions)) {
    $whereClause .= " AND " . implode(" AND ", $conditions);
}

/* filter untuk data NIHIL */
$nihilConditions = [];
$nihilParams     = [];
$nihilTypes      = '';
if ($jenis === 'musrenbang') {
    $nihilConditions[] = "n.jenis_usulan='musrenbang'";
} elseif ($jenis === 'rt') {
    $nihilConditions[] = "n.jenis_usulan='rt'";
}
if ($filter_rw) {
    $nihilConditions[] = "n.rw = ?";
    $nihilParams[]     = $filter_rw;
    $nihilTypes       .= 'i';
}
if ($filter_rt !== null) {
    $nihilConditions[] = "n.no_rt = ?";
    $nihilParams[]     = $filter_rt;
    $nihilTypes       .= 'i';
}
if ($filter_opd !== '') {
    $nihilConditions[] = "1=0";
}
$nihilWhere = "WHERE " . (!empty($nihilConditions) ? implode(" AND ", $nihilConditions) : "1=1");

/* ===============================
   HELPER: JALANKAN PREPARED QUERY
================================ */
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

/* ===============================
   DATA DUKUNG UNTUK FORM
================================ */
$all_rw = [];
$q = $conn->query("SELECT DISTINCT rw FROM usulan_warga WHERE is_deleted = 0 ORDER BY rw");
while ($r = $q->fetch_assoc()) $all_rw[] = $r['rw'];

$all_opd = [];
$q = $conn->query("SELECT DISTINCT perangkat_daerah FROM usulan_warga WHERE is_deleted = 0 ORDER BY perangkat_daerah");
while ($r = $q->fetch_assoc()) $all_opd[] = $r['perangkat_daerah'];

$all_usulan = [];
$q = $conn->query("SELECT id, uraian, perangkat_daerah, harga, tipe FROM usulan_musrenbang ORDER BY id ASC");
while ($r = $q->fetch_assoc()) $all_usulan[] = $r;

/* ===============================
   SUMMARY
================================ */
$result = execQuery(
    $conn,
    "SELECT COUNT(*) total FROM usulan_warga uw $whereClause",
    $paramTypes, $params
);
$total_usulan_warga = (int) $result->fetch_assoc()['total'];
$result = execQuery(
    $conn,
    "SELECT COUNT(*) total FROM usulan_nihil n $nihilWhere",
    $nihilTypes, $nihilParams
);
$total_usulan = $total_usulan_warga + (int) $result->fetch_assoc()['total'];

$result = execQuery(
    $conn,
    "SELECT COALESCE(SUM(subtotal),0) total FROM usulan_warga uw $whereClause",
    $paramTypes, $params
);
$total_anggaran = (int) $result->fetch_assoc()['total'];

$result = execQuery(
    $conn,
    "SELECT COUNT(DISTINCT rw) total FROM usulan_warga uw $whereClause",
    $paramTypes, $params
);
$total_rw = (int) $result->fetch_assoc()['total'];

$result = execQuery(
    $conn,
    "SELECT COUNT(DISTINCT no_rt) total FROM usulan_warga uw $whereClause AND uw.no_rt > 0",
    $paramTypes, $params
);
$total_rt = (int) $result->fetch_assoc()['total'];

/* ===============================
   RT TANPA USULAN (NIHIL)
================================ */
$rt_tanpa_usulan = [];
$tanpaConditions = ["n.no_rt BETWEEN 1 AND 21"];
$tanpaParams     = [];
$tanpaTypes      = '';
if ($jenis === 'musrenbang' || $jenis === 'rt') {
    $tanpaConditions[] = "n.jenis_usulan=?";
    $tanpaParams[]     = $jenis;
    $tanpaTypes       .= 's';
}
if ($filter_rw) {
    $tanpaConditions[] = "n.rw=?";
    $tanpaParams[]     = $filter_rw;
    $tanpaTypes       .= 'i';
}
if ($filter_rt !== null) {
    $tanpaConditions[] = "n.no_rt=?";
    $tanpaParams[]     = $filter_rt;
    $tanpaTypes       .= 'i';
}
$result = execQuery(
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
while ($d = $result->fetch_assoc()) {
    $rt_tanpa_usulan[] = ['rw' => (int) $d['rw'], 'no_rt' => (int) $d['no_rt']];
}

/* ===============================
   PAGINATION
================================ */
$total_halaman = max(1, (int) ceil($total_usulan / $per_page));
$hal           = min($hal, $total_halaman);
$offset        = ($hal - 1) * $per_page;

$queryParams = $_GET;
unset($queryParams['hal']);
$queryBase = http_build_query($queryParams);
$pageUrl = function ($p) use ($queryBase) {
    return '?' . ($queryBase !== '' ? $queryBase . '&' : '') . 'hal=' . $p;
};

/* ===============================
   GRAFIK PER RW / PER RT
================================ */
$rw_label = [];
$rw_data  = [];
$chartJudul = 'Usulan per RW';

if ($filter_rw) {
    $chartJudul = 'Usulan per RT (RW ' . $filter_rw . ')';
    $result = execQuery(
        $conn,
        "SELECT uw.no_rt, COUNT(*) jumlah FROM usulan_warga uw $whereClause GROUP BY uw.no_rt ORDER BY uw.no_rt",
        $paramTypes, $params
    );
    while ($d = $result->fetch_assoc()) {
        $noRt = (int) $d['no_rt'];
        $rw_label[] = $noRt === 0 ? 'Level RW' : 'RT ' . $noRt;
        $rw_data[]  = (int) $d['jumlah'];
    }
} else {
    $result = execQuery(
        $conn,
        "SELECT uw.rw, COUNT(*) jumlah FROM usulan_warga uw $whereClause GROUP BY uw.rw ORDER BY uw.rw",
        $paramTypes, $params
    );
    while ($d = $result->fetch_assoc()) {
        $rw_label[] = 'RW ' . $d['rw'];
        $rw_data[]  = (int) $d['jumlah'];
    }
}

/* ===============================
   GRAFIK PER OPD
================================ */
$opd_label = [];
$opd_data  = [];

$result = execQuery(
    $conn,
    "SELECT uw.perangkat_daerah, COUNT(*) jumlah FROM usulan_warga uw $whereClause GROUP BY uw.perangkat_daerah ORDER BY jumlah DESC",
    $paramTypes, $params
);
while ($d = $result->fetch_assoc()) {
    $opd_label[] = $d['perangkat_daerah'];
    $opd_data[]  = (int) $d['jumlah'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="icon" href="../favicon.ico?v=2" type="image/x-icon">
<meta charset="UTF-8">
<title>Dashboard Kelurahan | SIMPAN - Sistim Informasi Musrenbang Pandanwangi</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-light">
<div class="container-fluid p-4">
<div class="fs-3 fw-bold text-primary mb-2">SIMPAN</div>

<p class="text-secondary mb-3">SIMPAN - Sistim Informasi Musrenbang Pandanwangi</p>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">🏛️ Dashboard Kelurahan</h4>
    <div>
        <a href="index.php" class="btn btn-outline-primary btn-sm">🏠 Beranda</a>
        <a href="../logout.php" class="btn btn-outline-danger btn-sm">🚪 Logout</a>
    </div>
</div>

<!-- FILTER -->
<?php if ($isAdmin): ?>
<section class="card mb-3"><div class="card-body py-2 px-3">
    <?php if (!empty($_SESSION['deadline_saved'])): unset($_SESSION['deadline_saved']); ?>
    <div class="small text-success mb-2" role="status">Deadline berhasil disimpan.</div>
    <?php endif; ?>
    <form method="post" action="deadline.php" class="d-flex flex-wrap align-items-center gap-2">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['deadline_csrf'], ENT_QUOTES, 'UTF-8') ?>">
        <label for="proposalDeadline" class="fw-semibold small mb-0">Deadline Usulan RW</label>
        <span class="badge <?= $proposalClosed ? 'bg-danger' : 'bg-success' ?>"><?= $proposalClosed ? 'Ditutup' : 'Dibuka' ?></span>
        <input type="date" id="proposalDeadline" name="deadline" class="form-control form-control-sm" style="width:160px;max-width:100%" aria-describedby="deadlineHint" value="<?= $proposalDeadline ? $proposalDeadline->format('Y-m-d') : '' ?>">
        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
        <small id="deadlineHint" class="text-secondary">23:59:59 WIB · Kosongkan untuk tanpa batas.</small>
    </form>
</div></section>
<?php endif; ?>
<form method="get" class="row g-2 mb-3">

    <div class="col-md-2">
        <label class="form-label">Jenis Usulan</label>
        <select name="jenis" class="form-select" onchange="this.form.submit()">
            <option value="all" <?= $jenis=='all'?'selected':'' ?>>Semua</option>
            <option value="musrenbang" <?= $jenis=='musrenbang'?'selected':'' ?>>Musrenbang</option>
            <option value="rt" <?= $jenis=='rt'?'selected':'' ?>>RT Berkelas</option>
        </select>
    </div>

    <div class="col-md-2">
        <label class="form-label">RW</label>
        <select name="rw" class="form-select" onchange="this.form.submit()">
            <option value="">Semua RW</option>
            <?php foreach ($all_rw as $rwv): ?>
            <option value="<?= $rwv ?>" <?= ($filter_rw==$rwv?'selected':'') ?>>
                RW <?= $rwv ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-2">
        <label class="form-label">RT</label>
        <select name="rt" class="form-select" onchange="this.form.submit()" <?= !$filter_rw?'disabled':'' ?>>
            <option value="">Semua</option>
            <option value="0" <?= ($filter_rt===0?'selected':'') ?>>Level RW</option>
            <?php
            if ($filter_rw):
                $stmt_rt = $conn->prepare("
                    SELECT DISTINCT no_rt
                    FROM usulan_warga
                    WHERE rw = ? AND is_deleted = 0
                    ORDER BY no_rt
                ");
                $stmt_rt->bind_param("i", $filter_rw);
                $stmt_rt->execute();
                $res_rt = $stmt_rt->get_result();
                while ($r = $res_rt->fetch_assoc()):
            ?>
            <option value="<?= $r['no_rt'] ?>" <?= ($filter_rt==$r['no_rt']?'selected':'') ?>>
                RT <?= $r['no_rt'] ?>
            </option>
            <?php
                endwhile;
                $stmt_rt->close();
                endif;
            ?>
        </select>
    </div>

    <div class="col-md-4">
        <label class="form-label">Perangkat Daerah</label>
        <select name="opd" class="form-select" onchange="this.form.submit()">
            <option value="">Semua Perangkat</option>
            <?php foreach ($all_opd as $opdv): ?>
            <option value="<?= htmlspecialchars($opdv) ?>"
                <?= ($filter_opd==$opdv?'selected':'') ?>>
                <?= htmlspecialchars($opdv) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

</form>

<p class="text-muted mb-3">
    Filter Aktif:
    <strong>
        <?= $jenis === 'all' ? 'SEMUA' : ($jenis === 'rt' ? 'RT BERKELAS' : 'MUSRENBANG') ?>
        <?= $filter_rw ? " | RW $filter_rw" : "" ?>
        <?= ($filter_rt !== null ? ($filter_rt==0 ? " | Level RW" : " | RT $filter_rt") : "") ?>
        <?= $filter_opd ? " | ".htmlspecialchars($filter_opd) : "" ?>
    </strong>
</p>

<!-- SUMMARY -->
<div class="row mb-4">
    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body">
        <small>Total Usulan</small>
        <h4><?= $total_usulan ?></h4>
    </div></div></div>

    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body">
        <small>Total Anggaran</small>
        <h4>Rp <?= number_format($total_anggaran,0,',','.') ?></h4>
    </div></div></div>

    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body">
        <small>Jumlah RW</small>
        <h4><?= $total_rw ?></h4>
    </div></div></div>

    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body">
        <small>Jumlah RT</small>
        <h4><?= $total_rt ?></h4>
    </div></div></div>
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
        <div class="card shadow-sm"><div class="card-body">
            <h6><?= htmlspecialchars($chartJudul) ?></h6>
            <canvas id="chartRW"></canvas>
        </div></div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm"><div class="card-body">
            <h6>Distribusi Perangkat Daerah</h6>
            <canvas id="chartOPD"></canvas>
        </div></div>
    </div>
</div>

<!-- TABEL -->
<div class="card shadow-sm">
<div class="card-body">

<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0">Daftar Usulan</h6>
    <?php if ($isAdmin): ?>
    <button class="btn btn-primary btn-sm" onclick="openModal('create')">
        ➕ Tambah Usulan
    </button>
    <?php endif; ?>
</div>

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
    <?php if ($isAdmin): ?>
    <th class="text-center" style="width:100px">Aksi</th>
    <?php endif; ?>
</tr>
</thead>
<tbody id="tabelBody">
<?php
$no = $offset + 1;
$result = execQuery(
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
while ($d = $result->fetch_assoc()):
    $isNihil = ((int) $d['is_nihil'] === 1);
?>
<tr id="row-<?= $isNihil ? 'n-' . $d['source_id'] : $d['source_id'] ?>">
    <td><?= $no++ ?></td>
    <td><?= $isNihil ? 'NIHIL' : ($d['jenis_usulan'] === 'rt' ? 'RT Berkelas' : 'Musrenbang') ?></td>
    <td><?= $d['rw'] ?></td>
    <td><?= $d['no_rt'] ?></td>
    <td><?php if ($isNihil): ?>-<?php else: ?><?= htmlspecialchars($d['uraian']) ?> <small class="text-muted">(ID: <?= $d['usulan_id'] ?>)</small><?php endif; ?></td>
    <td><?= htmlspecialchars($d['permasalahan']) ?></td>
    <td><?= $isNihil ? '-' : htmlspecialchars($d['perangkat_daerah']) ?></td>
    <td><?= $isNihil ? '-' : $d['volume'] ?></td>
    <td>Rp <?= number_format($d['subtotal'],0,',','.') ?></td>
    <td><?= date('d-m-Y H:i', strtotime($d['created_at'])) ?></td>
    <td class="text-center">
        <?php if ($isAdmin && !$isNihil): ?>
        <button class="btn btn-warning btn-sm" onclick="openModal('edit', <?= $d['source_id'] ?>)" title="Edit">
            ✏️
        </button>
        <button class="btn btn-danger btn-sm" onclick="hapus(<?= $d['source_id'] ?>, '<?= htmlspecialchars(addslashes($d['permasalahan'])) ?>')" title="Hapus">
            🗑️
        </button>
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>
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

<!-- ============================================================
     MODAL CREATE / EDIT
============================================================ -->
<div class="modal fade" id="crudModal" tabindex="-1" aria-hidden="true">
<div class="modal-dialog modal-lg">
<div class="modal-content">

    <div class="modal-header">
        <h5 class="modal-title" id="modalTitle">Tambah Usulan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>

    <form id="crudForm" enctype="multipart/form-data" onsubmit="return submitForm(event)">
    <input type="hidden" name="action" id="formAction" value="create">
    <input type="hidden" name="id" id="formId">

    <div class="modal-body">

        <!-- Jenis & RW & RT -->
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
                <label class="form-label">RW <span class="text-danger">*</span></label>
                <select name="rw" id="f_rw" class="form-select" required onchange="refreshSisaAnggaran()">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($all_rw as $rwv): ?>
                    <option value="<?= $rwv ?>">RW <?= $rwv ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4" id="div_rt">
                <label class="form-label">No RT <span class="text-danger">*</span></label>
                <input type="number" name="no_rt" id="f_no_rt" class="form-control" min="0" max="21" value="0" oninput="refreshSisaAnggaran()">
            </div>
        </div>

        <!-- Perangkat & Usulan -->
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">Perangkat Daerah <span class="text-danger">*</span></label>
                <select name="perangkat_daerah" id="f_perangkat" class="form-select" required onchange="loadUraian(); refreshSisaAnggaran()">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($all_opd as $opdv): ?>
                    <option value="<?= htmlspecialchars($opdv) ?>"><?= htmlspecialchars($opdv) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text" id="f_sisa_anggaran"></div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Uraian / Usulan <span class="text-danger">*</span></label>
                <select name="usulan_id" id="f_usulan_id" class="form-select" required onchange="fillHarga()">
                    <option value="">-- Pilih Perangkat Dahulu --</option>
                    <?php foreach ($all_usulan as $u): ?>
                    <option value="<?= $u['id'] ?>"
                            data-harga="<?= $u['harga'] ?>"
                            data-perangkat="<?= htmlspecialchars($u['perangkat_daerah']) ?>">
                        <?= htmlspecialchars($u['uraian']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Volume & Harga & Subtotal -->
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

        <!-- Permasalahan -->
        <div class="mb-3">
            <label class="form-label">Permasalahan <span class="text-danger">*</span></label>
            <textarea name="permasalahan" id="f_permasalahan" class="form-control" rows="3" required placeholder="Jelaskan permasalahan..."></textarea>
        </div>

        <!-- Kelompok Sasaran -->
        <div class="mb-3">
            <label class="form-label">Kelompok Sasaran</label>
            <textarea name="kelompok_sasaran" id="f_kelompok" class="form-control" rows="2" placeholder="Contoh: Warga RT 05 RW 08"></textarea>
        </div>

        <!-- Alamat -->
        <div class="mb-3">
            <label class="form-label">Alamat Lokasi</label>
            <textarea name="alamat" id="f_alamat" class="form-control" rows="2" placeholder="Alamat lokasi kegiatan"></textarea>
        </div>

        <!-- Upload Gambar -->
        <div class="mb-3">
            <label class="form-label">Upload Gambar</label>
            <input type="file" name="gambar[]" id="f_gambar" class="form-control" accept="image/*" multiple>
            <div class="form-text">Boleh lebih dari satu. Format JPG, PNG, GIF, atau WEBP. Maks 5 MB per gambar.</div>
            <div id="f_gambar_existing" class="d-flex flex-wrap gap-2 mt-2"></div>
        </div>

    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary" id="btnSubmit">💾 Simpan</button>
    </div>

    </form>

</div>
</div>
</div>

<!-- ============================================================
     MODAL KONFIRMASI HAPUS
============================================================ -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
<div class="modal-dialog modal-sm modal-dialog-centered">
<div class="modal-content">

    <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">⚠️ Konfirmasi Hapus</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
    </div>

    <div class="modal-body text-center">
        <p>Yakin ingin menyembunyikan usulan ini?</p>
        <p class="text-muted small" id="deleteInfo"></p>
    </div>

    <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger btn-sm" id="btnConfirmDelete">🙈 Sembunyikan</button>
    </div>

</div>
</div>
</div>

<!-- TOAST -->
<div id="toast" class="position-fixed top-0 end-0 p-3" style="z-index:9999;display:none">
    <div class="alert alert-success alert-dismissible fade show" role="alert" id="toastMsg">
        <span id="toastText"></span>
        <button type="button" class="btn-close" onclick="document.getElementById('toast').style.display='none'"></button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ==============================
   DATA DUKUNG DARI PHP
============================== */
const allUraian = <?= json_encode($all_usulan) ?>;
let crudModal, deleteModal;
let deleteId = null;

document.addEventListener('DOMContentLoaded', function() {
    crudModal   = new bootstrap.Modal(document.getElementById('crudModal'));
    deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
});

/* ==============================
   TOAST
============================== */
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

/* ==============================
   TOGGLE RT FIELD
============================== */
function toggleRtField() {
    const jenis = document.getElementById('f_jenis').value;
    const showRt = (jenis === 'rt' || jenis === 'musrenbang');
    const noRt = document.getElementById('f_no_rt');
    document.getElementById('div_rt').style.display = showRt ? '' : 'none';
    noRt.min = (jenis === 'rt') ? '1' : '0';
    noRt.required = showRt;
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

/* ==============================
   SISA ANGGARAN
============================== */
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
    const rw = document.getElementById('f_rw').value;
    const noRt = document.getElementById('f_no_rt').value || 0;
    if (!jenis || !perangkat || !rw) return;
    const exclude = document.getElementById('formAction').value === 'update' ? (document.getElementById('formId').value || 0) : 0;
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

/* ==============================
   FILTER URAIAN BY PERANGKAT
============================== */
function loadUraian() {
    const perangkat = document.getElementById('f_perangkat').value;
    const sel = document.getElementById('f_usulan_id');
    sel.innerHTML = '<option value="">-- Memuat... --</option>';

    const tipe = document.getElementById('f_jenis').value === 'rt' ? 'RTB' : 'Musrenbang';
    const filtered = allUraian.filter(u => u.perangkat_daerah === perangkat && u.tipe === tipe);
    sel.innerHTML = '<option value="">-- Pilih Uraian --</option>';
    filtered.forEach(u => {
        const opt = document.createElement('option');
        opt.value = u.id;
        opt.textContent = u.uraian;
        opt.dataset.harga = u.harga;
        opt.dataset.perangkat = u.perangkat_daerah;
        sel.appendChild(opt);
    });

    document.getElementById('f_harga_display').value = '';
    document.getElementById('f_subtotal_display').value = '';
}

/* ==============================
   FILL HARGA & SUBTOTAL
============================== */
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
    const vol   = parseInt(document.getElementById('f_volume').value) || 0;
    const sub   = harga * vol;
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

/* ==============================
   OPEN MODAL CREATE / EDIT
============================== */
function openModal(mode, id) {
    document.getElementById('crudForm').reset();
    toggleRtField();
    document.getElementById('formAction').value = (mode === 'edit') ? 'update' : 'create';
    document.getElementById('formId').value = '';
    document.getElementById('modalTitle').textContent = (mode === 'edit') ? 'Edit Usulan' : 'Tambah Usulan';
    document.getElementById('btnSubmit').textContent = (mode === 'edit') ? '💾 Update' : '💾 Simpan';
    document.getElementById('div_rt').style.display = 'none';
    document.getElementById('f_harga_display').value = '';
    document.getElementById('f_subtotal_display').value = '';
    renderExistingImages([]);

    /* reset uraian dropdown */
    document.getElementById('f_usulan_id').innerHTML = '<option value="">-- Pilih Perangkat Dahulu --</option>';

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
                document.getElementById('f_rw').value = d.rw;
                document.getElementById('f_no_rt').value = d.no_rt;
                document.getElementById('f_perangkat').value = d.perangkat_daerah;

                /* isi dropdown uraian */
                loadUraian();
                /* set value setelah load */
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

/* ==============================
   SUBMIT FORM (CREATE / UPDATE)
============================== */
function submitForm(e) {
    e.preventDefault();
    const form = document.getElementById('crudForm');
    const fd   = new FormData(form);

    const btn = document.getElementById('btnSubmit');
    btn.disabled = true;
    btn.textContent = '⏳ Menyimpan...';

    fetch('crud.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(j => {
            btn.disabled = false;
            btn.textContent = fd.get('action') === 'update' ? '💾 Update' : '💾 Simpan';
            if (j.ok) {
                showToast(j.msg, false);
                crudModal.hide();
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(j.msg, true);
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.textContent = '💾 Simpan';
            showToast('Terjadi kesalahan jaringan', true);
        });

    return false;
}

/* ==============================
   DELETE
============================== */
function hapus(id, info) {
    deleteId = id;
    document.getElementById('deleteInfo').textContent = info;
    deleteModal.show();
}

document.getElementById('btnConfirmDelete').addEventListener('click', function() {
    if (!deleteId) return;

    const btn = this;
    btn.disabled = true;
    btn.textContent = '⏳ Menyembunyikan...';

    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', deleteId);

    fetch('crud.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(j => {
            btn.disabled = false;
            btn.textContent = '🙈 Sembunyikan';
            if (j.ok) {
                showToast(j.msg, false);
                deleteModal.hide();
                const row = document.getElementById('row-' + deleteId);
                if (row) row.remove();
            } else {
                showToast(j.msg, true);
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.textContent = '🙈 Sembunyikan';
            showToast('Gagal menghapus data', true);
        });
});
</script>

<script>
new Chart(document.getElementById('chartRW'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($rw_label) ?>,
        datasets: [{
            label: 'Jumlah Usulan',
            data: <?= json_encode($rw_data) ?>
        }]
    }
});

new Chart(document.getElementById('chartOPD'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($opd_label) ?>,
        datasets: [{
            data: <?= json_encode($opd_data) ?>
        }]
    }
});
</script>

</body>
</html>
