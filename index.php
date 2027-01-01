<?php
session_start();
if (!isset($_SESSION["login"]) || $_SESSION["login"] !== true) {
    header("Location: login.php");
    exit;
}
$rw_login = (int) $_SESSION["rw"];
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/deadline.php';
$proposalDeadline = proposalDeadline($conn);
$proposalClosed = proposalsClosed($proposalDeadline);

/* Token sekali pakai untuk mencegah usulan tersimpan ganda saat tombol back ditekan. */
if (empty($_SESSION['usulan_form_token'])) {
    $_SESSION['usulan_form_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="icon" href="favicon.ico?v=2" type="image/x-icon">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Form Usulan | SIMPAN - Sistim Informasi Musrenbang Pandanwangi</title>

<!-- Font Awesome 6 (free) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
/* ====================================================
   RESET & BASE
==================================================== */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --primary: #2563eb;
    --primary-hover: #1d4ed8;
    --primary-light: #eff6ff;
    --success: #16a34a;
    --success-light: #f0fdf4;
    --warning: #f59e0b;
    --danger: #dc2626;
    --gray-50: #f9fafb;
    --gray-100: #f3f4f6;
    --gray-200: #e5e7eb;
    --gray-300: #d1d5db;
    --gray-400: #9ca3af;
    --gray-500: #6b7280;
    --gray-600: #4b5563;
    --gray-700: #374151;
    --gray-800: #1f2937;
    --gray-900: #111827;
    --radius: 12px;
    --radius-sm: 8px;
    --shadow: 0 1px 3px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.06);
    --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.08), 0 2px 4px -1px rgba(0,0,0,0.04);
    --shadow-lg: 0 10px 25px -3px rgba(0,0,0,0.08), 0 4px 8px -4px rgba(0,0,0,0.04);
    --transition: 0.2s ease;
}

html { scroll-behavior: smooth; }

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    padding: 24px 16px 48px;
    color: var(--gray-800);
}

/* ====================================================
   NAVBAR
==================================================== */
.navbar {
    max-width: 960px;
    margin: 0 auto 28px;
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-radius: var(--radius);
    padding: 16px 24px;
    box-shadow: var(--shadow-lg);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.navbar-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 800;
    font-size: 18px;
    color: var(--gray-900);
}

.navbar-brand .brand-icon {
    width: 38px;
    height: 38px;
    background: linear-gradient(135deg, var(--primary), #7c3aed);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 18px;
}

.navbar-brand span { background: linear-gradient(135deg, var(--primary), #7c3aed); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }

.navbar-right {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 16px;
}

.navbar-badge {
    display: flex;
    align-items: center;
    gap: 6px;
    background: var(--primary-light);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    color: var(--primary);
}

.navbar-badge i { font-size: 14px; }

.btn-logout {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--gray-100);
    color: var(--gray-600);
    padding: 8px 16px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: var(--transition);
}

.btn-logout:hover {
    background: #fef2f2;
    color: var(--danger);
}

.btn-preview {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: 8px;
    background: var(--primary);
    color: #fff;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

.btn-preview:hover { background: var(--primary-dark, #1d4ed8); }

/* ====================================================
   CARD
==================================================== */
.card {
    max-width: 960px;
    margin: 0 auto;
    background: #ffffff;
    border-radius: var(--radius);
    box-shadow: var(--shadow-lg);
    overflow: hidden;
}

.card-header {
    background: linear-gradient(135deg, var(--gray-50), #fff);
    padding: 28px 32px 20px;
    border-bottom: 1px solid var(--gray-200);
}

.card-header h1 {
    font-size: 22px;
    font-weight: 800;
    color: var(--gray-900);
    margin-bottom: 4px;
}

.card-header p {
    font-size: 14px;
    color: var(--gray-500);
}

.card-body { padding: 28px 32px 32px; }

/* ====================================================
   PROGRESS STEPS
==================================================== */
.form-steps {
    display: flex;
    gap: 4px;
    margin-bottom: 28px;
    padding: 0 32px;
    padding-top: 20px;
}

.form-step {
    flex: 1;
    height: 4px;
    background: var(--gray-200);
    border-radius: 4px;
    transition: var(--transition);
}

.form-step.active { background: var(--primary); }

.form-step.done { background: var(--success); }

/* ====================================================
   FORM SECTIONS
==================================================== */
.form-section {
    margin-bottom: 28px;
}

.form-section:last-child { margin-bottom: 0; }

.section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 15px;
    font-weight: 700;
    color: var(--gray-700);
    margin-bottom: 16px;
    padding-bottom: 8px;
    border-bottom: 2px solid var(--gray-100);
}

.section-title i {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    color: #fff;
    background: var(--primary);
}

.section-title .step-badge {
    font-size: 11px;
    font-weight: 700;
    color: var(--gray-400);
    margin-left: auto;
}

/* ====================================================
   FORM FIELDS
==================================================== */
.form-group {
    margin-bottom: 18px;
}

.form-group:last-child { margin-bottom: 0; }

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
    margin-bottom: 18px;
}

.form-row:last-child { margin-bottom: 0; }

.form-label {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 600;
    color: var(--gray-700);
    margin-bottom: 6px;
}

.form-label i {
    font-size: 12px;
    color: var(--gray-400);
}

.form-label .required {
    color: var(--danger);
    margin-left: 2px;
}

.form-control,
.form-select,
.form-textarea {
    width: 100%;
    padding: 10px 14px;
    font-size: 14px;
    font-family: inherit;
    color: var(--gray-800);
    background: #fff;
    border: 1.5px solid var(--gray-200);
    border-radius: var(--radius-sm);
    transition: var(--transition);
    outline: none;
}

.form-control:focus,
.form-select:focus,
.form-textarea:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
}

.form-control:disabled,
.form-select:disabled,
.form-textarea:read-only {
    background: var(--gray-50);
    color: var(--gray-500);
    cursor: not-allowed;
    border-style: dashed;
}

.form-textarea {
    resize: vertical;
    min-height: 80px;
    line-height: 1.5;
}

.form-control::placeholder,
.form-textarea::placeholder {
    color: var(--gray-400);
}

.form-hint {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    color: var(--gray-400);
    margin-top: 4px;
}

.form-hint i { font-size: 11px; }

.char-count {
    font-size: 11px;
    color: var(--gray-400);
    text-align: right;
    margin-top: 2px;
}

.char-count.warning { color: var(--warning); }
.char-count.over { color: var(--danger); font-weight: 600; }

/* animated slide for RT */
#form_rt {
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin: 0;
    transition: max-height 0.35s ease, opacity 0.3s ease, margin 0.3s ease;
}

#form_rt.visible {
    max-height: 120px;
    opacity: 1;
    margin-bottom: 18px;
}

/* ====================================================
   DEFINISI CARD (READONLY)
==================================================== */
.definisi-card {
    background: var(--gray-50);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-sm);
    padding: 12px 14px;
    min-height: 60px;
    font-size: 13px;
    line-height: 1.6;
    color: var(--gray-600);
    cursor: default;
}

.definisi-card:empty::before {
    content: "Pilih uraian untuk melihat definisi";
    color: var(--gray-400);
    font-style: italic;
}

/* ====================================================
   FILE UPLOAD
==================================================== */
.file-upload-wrapper {
    position: relative;
}

.file-upload-area {
    border: 2px dashed var(--gray-300);
    border-radius: var(--radius-sm);
    padding: 28px 20px;
    text-align: center;
    cursor: pointer;
    transition: var(--transition);
    background: var(--gray-50);
}

.file-upload-area:hover,
.file-upload-area.dragover {
    border-color: var(--primary);
    background: var(--primary-light);
}

.file-upload-area i {
    font-size: 32px;
    color: var(--gray-400);
    margin-bottom: 8px;
    display: block;
}

.file-upload-area .upload-text {
    font-size: 14px;
    font-weight: 600;
    color: var(--gray-600);
}

.file-upload-area .upload-hint {
    font-size: 12px;
    color: var(--gray-400);
    margin-top: 4px;
}

.file-upload-area.has-files {
    border-style: solid;
    border-color: var(--success);
    background: var(--success-light);
}

.file-input {
    display: none;
}

.file-preview {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
}

.file-preview-item {
    position: relative;
    width: 72px;
    height: 72px;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid var(--gray-200);
    background: var(--gray-50);
}

.file-preview-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.file-preview-item .remove-file {
    position: absolute;
    top: 2px;
    right: 2px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: rgba(0,0,0,0.5);
    color: #fff;
    border: none;
    font-size: 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: var(--transition);
}

.file-preview-item:hover .remove-file { opacity: 1; }

/* ====================================================
   SUBMIT BUTTON
==================================================== */
.submit-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid var(--gray-200);
}

.submit-info {
    font-size: 13px;
    color: var(--gray-500);
}

.submit-info i { margin-right: 4px; }

.btn-submit {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 28px;
    font-size: 15px;
    font-weight: 700;
    font-family: inherit;
    color: #fff;
    background: linear-gradient(135deg, var(--primary), #7c3aed);
    border: none;
    border-radius: var(--radius-sm);
    cursor: pointer;
    transition: var(--transition);
    box-shadow: 0 4px 10px rgba(37,99,235,0.25);
    position: relative;
    overflow: hidden;
}

.btn-submit:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(37,99,235,0.35);
}

.btn-submit:active {
    transform: translateY(0);
}

.btn-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.btn-submit .spinner {
    display: none;
    width: 18px;
    height: 18px;
    border: 2px solid rgba(255,255,255,0.3);
    border-top-color: #fff;
    border-radius: 50%;
    animation: spin 0.6s linear infinite;
}

.btn-submit.loading .spinner { display: inline-block; }
.btn-submit.loading .btn-text { opacity: 0.7; }

@keyframes spin { to { transform: rotate(360deg); } }

/* ====================================================
   AUTOCOMPLETE DATALIST OVERLAY
==================================================== */
input[list]::-webkit-calendar-picker-indicator {
    opacity: 0.4;
    cursor: pointer;
}

/* ====================================================
   TOAST NOTIFICATION
==================================================== */
.toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.toast {
    padding: 14px 20px;
    border-radius: var(--radius-sm);
    font-size: 14px;
    font-weight: 500;
    box-shadow: var(--shadow-lg);
    animation: toastIn 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
    max-width: 400px;
    backdrop-filter: blur(8px);
}

.toast-success { background: #065f46; color: #fff; }
.toast-error { background: #991b1b; color: #fff; }
.toast-info { background: var(--primary); color: #fff; }

.toast i { font-size: 16px; }

@keyframes toastIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

/* ====================================================
   RESPONSIVE
==================================================== */
@media (max-width: 640px) {
    body { padding: 12px 8px 32px; }
    .card-header { padding: 20px 18px 16px; }
    .card-body { padding: 20px 18px 24px; }
    .form-row { grid-template-columns: 1fr; }
    .navbar { padding: 12px 16px; }
    .navbar-brand { font-size: 15px; }
    .form-steps { padding: 16px 18px 0; }
    .btn-submit { width: 100%; justify-content: center; }
    .submit-bar { flex-direction: column-reverse; }
}

/* ====================================================
   PRINT
==================================================== */
@media print {
    body { background: #fff; padding: 0; }
    .navbar, .form-steps, .btn-submit, .file-upload-wrapper { display: none; }
    .card { box-shadow: none; border: 1px solid #ddd; }
}
</style>
</head>

<body>

<!-- ====================================================
   TOAST CONTAINER
==================================================== -->
<div class="toast-container" id="toastContainer"></div>

<!-- ====================================================
   NAVBAR
==================================================== -->
<nav class="navbar">
    <div class="navbar-brand">
        <span>SIMPAN</span>
        
    </div>
    <div class="navbar-right">
        <div class="navbar-badge">
            <i class="fas fa-user"></i>
            RW <?= htmlspecialchars($rw_login) ?>
        </div>
        <a href="dashboard/index.php" class="btn-preview">
            <i class="fas fa-chart-column" aria-hidden="true"></i>
            Dashboard Usulan
        </a>
        <a href="preview_cetak.php" class="btn-preview">
            <i class="fas fa-print" aria-hidden="true"></i>
            Preview Cetak
        </a>
        <a href="logout.php" class="btn-logout">
            <i class="fas fa-right-from-bracket"></i>
            Logout
        </a>
    </div>
</nav>

<!-- ====================================================
   MAIN CARD
==================================================== -->
<div class="card">

    <!-- HEADER -->
    <div class="card-header">
        <h1><i class="fas fa-pen-to-square" style="margin-right:8px;color:var(--primary)"></i>Form Usulan Kegiatan</h1>
        <p>SIMPAN - Sistim Informasi Musrenbang Pandanwangi</p>
        <p>Musrenbang Kota Malang Tahun 2026 — Kelurahan Pandanwangi</p>
    </div>

    <!-- STEPS -->
    <div class="form-steps" id="formSteps">
        <div class="form-step active" data-step="1"></div>
        <div class="form-step" data-step="2"></div>
        <div class="form-step" data-step="3"></div>
    </div>

    <!-- BODY -->
    <div class="card-body">

        <div role="status" style="padding:16px;margin-bottom:16px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc">
            <?php if ($proposalClosed): ?>
                <strong>Pembuatan usulan sudah ditutup.</strong> Batas akhir: <?= $proposalDeadline->format('d-m-Y H:i:s') ?> WIB.
                Anda tetap dapat melihat Dashboard Usulan dan Preview Cetak.
            <?php elseif ($proposalDeadline): ?>
                Batas akhir pembuatan usulan: <strong><?= $proposalDeadline->format('d-m-Y H:i:s') ?> WIB</strong>.
            <?php else: ?>
                Pembuatan usulan dibuka. Belum ada batas waktu.
            <?php endif; ?>
        </div>
        <form id="mainForm"
              data-rw="<?= (int) $rw_login ?>"
              method="post"
              action="simpan_usulan.php"
              enctype="multipart/form-data"
              novalidate>

            <input type="hidden" name="form_token" value="<?= htmlspecialchars($_SESSION['usulan_form_token'], ENT_QUOTES, 'UTF-8') ?>">

            <!-- ===== SECTION 1: JENIS USULAN & IDENTITAS ===== -->
            <div class="form-section" data-section="1">
                <div class="section-title">
                    <i class="fas fa-tag"></i>
                    Jenis Usulan
                    <span class="step-badge">Langkah 1</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="jenis_usulan">
                        <i class="fas fa-list"></i>
                        Jenis Usulan <span class="required">*</span>
                    </label>
                    <select id="jenis_usulan" name="jenis_usulan" class="form-select" required>
                        <option value="">-- Pilih Jenis Usulan --</option>
                        <option value="rt">🏡 RT Berkelas</option>
                        <option value="musrenbang">🏙️ Musrenbang</option>
                    </select>
                </div>

                <!-- NIHIL -->
                <div id="form_nihil" style="display:none;margin-top:16px">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="nihil" name="nihil" value="1">
                        <label class="form-check-label" for="nihil">
                            Tidak ada usulan / NIHIL
                        </label>
                    </div>
                    <div class="form-hint">
                        <i class="fas fa-info-circle"></i>
                        Centang jika tidak ada usulan. Form 1.3 dan 2.3 tetap bisa dibuat dengan keterangan NIHIL.
                    </div>
                </div>

                <!-- NO RT -->
                <div id="form_rt">
                    <label class="form-label" for="no_rt">
                        <i class="fas fa-home"></i>
                        Nomor RT <span class="required">*</span>
                    </label>
                    <select id="no_rt" name="no_rt" class="form-select">
                        <option value="">-- Pilih RT --</option>
                        <option value="0" data-jenis="musrenbang" hidden>RT 00 (Lingkup RW)</option>
                        <?php for ($i = 1; $i <= 21; $i++): ?>
                            <option value="<?= $i ?>">RT <?= sprintf("%02d", $i) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <!-- ===== SECTION 2: USULAN ===== -->
            <div class="form-section" data-section="2" id="sectionDetail">
                <div class="section-title">
                    <i class="fas fa-file-circle-check"></i>
                    Detail Usulan
                    <span class="step-badge">Langkah 2</span>
                </div>

                <!-- PERANGKAT DAERAH -->
                <div class="form-group">
                    <label class="form-label" for="perangkat">
                        <i class="fas fa-building"></i>
                        Perangkat Daerah <span class="required">*</span>
                    </label>
                    <select id="perangkat" name="perangkat_daerah" class="form-select" disabled required>
                        <option value="">-- Pilih Perangkat Daerah --</option>
                    </select>
                    <div class="form-hint">
                        <i class="fas fa-info-circle"></i>
                        Pilih jenis usulan terlebih dahulu
                    </div>
                    <div class="form-hint" id="sisaAnggaran" style="display:none;margin-top:6px"></div>
                </div>

                <!-- URAIAN -->
                <div class="form-group">
                    <label class="form-label" for="uraian">
                        <i class="fas fa-pencil"></i>
                        Uraian Usulan <span class="required">*</span>
                    </label>
                    <div class="uraian-wrapper" style="position:relative">
                        <input type="text"
                               class="form-control"
                               id="uraian"
                               list="list_uraian"
                               name="uraian_text"
                               placeholder="Ketik untuk mencari uraian..."
                               disabled
                               autocomplete="off"
                               required>
                        <datalist id="list_uraian"></datalist>
                    </div>
                    <div class="form-hint">
                        <i class="fas fa-search"></i>
                        Ketik nama kegiatan atau pilih dari daftar
                    </div>
                </div>

                <input type="hidden" id="usulan_id" name="usulan_id">

                <!-- DEFINISI -->
                <div class="form-group">
                    <label class="form-label" for="definisi">
                        <i class="fas fa-book-open"></i>
                        Definisi
                    </label>
                    <div class="definisi-card" id="definisi"></div>
                </div>

                <!-- SATUAN & HARGA -->
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="satuan">
                            <i class="fas fa-ruler"></i>
                            Satuan
                        </label>
                        <input type="text" class="form-control" id="satuan" readonly placeholder="—">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="harga">
                            <i class="fas fa-coins"></i>
                            Harga Satuan
                        </label>
                        <input type="text" class="form-control" id="harga" readonly placeholder="—">
                    </div>
                </div>

                <!-- VOLUME & SUBTOTAL -->
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="volume">
                            <i class="fas fa-cubes"></i>
                            Volume <span class="required">*</span>
                        </label>
                        <input type="number" class="form-control" id="volume" name="volume"
                               min="1" placeholder="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="subtotal">
                            <i class="fas fa-calculator"></i>
                            Subtotal Biaya
                        </label>
                        <input type="text" class="form-control" id="subtotal" readonly placeholder="Rp 0">
                        <div class="form-hint" id="proyeksiSisa" style="display:none;margin-top:6px"></div>
                    </div>
                </div>

                <!-- PERMASALAHAN -->
                <div class="form-group">
                    <label class="form-label" for="permasalahan">
                        <i class="fas fa-triangle-exclamation"></i>
                        Permasalahan <span class="required">*</span>
                    </label>
                    <textarea class="form-textarea" id="permasalahan"
                              name="permasalahan" rows="4"
                              placeholder="Jelaskan permasalahan yang terjadi di lapangan..."
                              maxlength="500" required></textarea>
                    <div class="char-count" id="permasalahanCount">0 / 500</div>
                </div>
            </div>

            <!-- ===== SECTION 3: LOKASI & LAMPIRAN ===== -->
            <div class="form-section" data-section="3" id="sectionLokasi">
                <div class="section-title">
                    <i class="fas fa-map-location-dot"></i>
                    Lokasi &amp; Lampiran
                    <span class="step-badge">Langkah 3</span>
                </div>

                <!-- KELOMPOK SASARAN -->
                <div class="form-group">
                    <label class="form-label" for="kelompok_sasaran">
                        <i class="fas fa-users"></i>
                        Kelompok Sasaran <span class="required">*</span>
                    </label>
                    <textarea class="form-textarea" id="kelompok_sasaran"
                              name="kelompok_sasaran" rows="3"
                              placeholder="Contoh: Warga RT 05 RW 08, atau Siswa SDN Pandanwangi..."
                              maxlength="300" required></textarea>
                    <div class="char-count" id="kelompokCount">0 / 300</div>
                </div>

                <!-- ALAMAT -->
                <div class="form-group">
                    <label class="form-label" for="alamat">
                        <i class="fas fa-location-dot"></i>
                        Alamat Lokasi Kegiatan <span class="required">*</span>
                    </label>
                    <textarea class="form-textarea" id="alamat"
                              name="alamat" rows="3"
                              placeholder="Contoh: Jl. Pandanwangi No. 10, RT 05 RW 08, Kelurahan Pandanwangi..."
                              maxlength="400" required></textarea>
                    <div class="char-count" id="alamatCount">0 / 400</div>
                </div>

                <!-- UPLOAD GAMBAR -->
                <div class="form-group">
                    <label class="form-label" for="gambarInput">
                        <i class="fas fa-camera"></i>
                        Upload Gambar Kondisi Lapangan
                    </label>
                    <div class="file-upload-wrapper">
                        <div class="file-upload-area" id="fileUploadArea">
                            <i class="fas fa-cloud-arrow-up"></i>
                            <div class="upload-text">Klik atau seret gambar ke sini</div>
                            <div class="upload-hint">Format: JPG, PNG — Maksimal 5 file</div>
                        </div>
                        <input type="file" class="file-input" id="gambarInput"
                               name="gambar[]" accept="image/*" multiple>
                        <div class="file-preview" id="filePreview"></div>
                    </div>
                    <div class="form-hint">
                        <i class="fas fa-lightbulb"></i>
                        Disarankan untuk usulan fisik (foto kondisi lapangan)
                    </div>
                </div>
            </div>

            <!-- SUBMIT BAR -->
            <div class="submit-bar">
                <div class="submit-info">
                    <i class="fas fa-shield-halved"></i>
                    Data akan diverifikasi sebelum diproses
                </div>
                <button type="submit" class="btn-submit" id="btnSubmit" <?= $proposalClosed ? 'disabled' : '' ?>>
                    <span class="spinner"></span>
                    <span class="btn-text"><i class="fas fa-floppy-disk"></i> Simpan Usulan</span>
                </button>
            </div>

        </form>

    </div><!-- /card-body -->
</div><!-- /card -->

<!-- ====================================================
   JAVASCRIPT
==================================================== -->
<script>
(function() {
    'use strict';

    /* ---- DOM refs ---- */
    const jenis         = document.getElementById('jenis_usulan');
    const formRT        = document.getElementById('form_rt');
    const noRT          = document.getElementById('no_rt');
    const formNihil     = document.getElementById('form_nihil');
    const nihil         = document.getElementById('nihil');
    const sectionDetail = document.getElementById('sectionDetail');
    const sectionLokasi = document.getElementById('sectionLokasi');
    const perangkat     = document.getElementById('perangkat');
    const uraianInput   = document.getElementById('uraian');
    const uraianList    = document.getElementById('list_uraian');
    const usulanId      = document.getElementById('usulan_id');
    const definisi      = document.getElementById('definisi');
    const satuan        = document.getElementById('satuan');
    const hargaInput    = document.getElementById('harga');
    const volumeInput   = document.getElementById('volume');
    const subtotalInput = document.getElementById('subtotal');
    const proyeksiSisa = document.getElementById('proyeksiSisa');
    const permasalahan  = document.getElementById('permasalahan');
    const kelompok      = document.getElementById('kelompok_sasaran');
    const alamat        = document.getElementById('alamat');
    const mainForm      = document.getElementById('mainForm');
    const btnSubmit     = document.getElementById('btnSubmit');
    const steps         = document.querySelectorAll('.form-step');
    const sisaAnggaran  = document.getElementById('sisaAnggaran');
    const rwLogin       = parseInt((mainForm.dataset && mainForm.dataset.rw) || 0, 10) || 0;

    /* ---- file upload ---- */
    const fileArea     = document.getElementById('fileUploadArea');
    const fileInput    = document.getElementById('gambarInput');
    const filePreview  = document.getElementById('filePreview');

    let hargaNumeric = 0;
    let currentSisa = null;
    let uploadedFiles = [];


    /* ================================================
       TOAST
    ================================================ */
    function showToast(message, type) {
        type = type || 'info';
        const container = document.getElementById('toastContainer');
        const icons = { success: 'fa-circle-check', error: 'fa-circle-xmark', info: 'fa-circle-info' };
        const toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.innerHTML = '<i class="fas ' + (icons[type] || icons.info) + '"></i> ' + message;
        container.appendChild(toast);
        setTimeout(function() {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            toast.style.transition = '0.3s ease';
            setTimeout(function() { toast.remove(); }, 300);
        }, 4000);
    }

    /* ================================================
       STEPS
    ================================================ */
    function updateSteps() {
        var active = 1;
        if (jenis.value) active = 2;
        if (usulanId.value) active = 3;

        steps.forEach(function(s, i) {
            s.classList.remove('active', 'done');
            if (i + 1 < active) s.classList.add('done');
            else if (i + 1 === active) s.classList.add('active');
        });
    }

    /* ================================================
       LOAD PERANGKAT
    ================================================ */
    function loadPerangkat() {
        perangkat.disabled = true;
        var selectedJenis = jenis.value;
        perangkat.innerHTML = '<option value="">-- Pilih Perangkat Daerah --</option>';

        fetch('get_perangkat.php?jenis_usulan=' + encodeURIComponent(selectedJenis))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (jenis.value !== selectedJenis) return;
                perangkat.innerHTML = '<option value="">-- Pilih Perangkat Daerah --</option>';
                data.forEach(function(p) {
                    if (!p || !p.trim()) return; // skip empty values
                    var o = document.createElement('option');
                    o.value = p;
                    o.textContent = p;
                    perangkat.appendChild(o);
                });
                perangkat.disabled = false;
            })
            .catch(function() {
                if (jenis.value !== selectedJenis) return;
                showToast('Gagal memuat data perangkat daerah', 'error');
            });
    }

    /* ================================================
       UPDATE DEFINISI / DETAIL
    ================================================ */
    function updateDetail() {
        definisi.textContent = '';
        satuan.value = '';
        hargaInput.value = '';
        volumeInput.value = '';
        subtotalInput.value = '';
        hargaNumeric = 0;
        updateProyeksi();
        updateSteps();
    }

    /* ================================================
       JENIS USULAN
    ================================================ */
    jenis.addEventListener('change', function() {
        var isRT = jenis.value === 'rt';
        var isMusrenbang = jenis.value === 'musrenbang';
        if (isRT || isMusrenbang) {
            formRT.classList.add('visible');
            noRT.required = true;
        } else {
            formRT.classList.remove('visible');
            noRT.required = false;
            noRT.value = '';
        }

        /* Opsi RT 00 hanya untuk Musrenbang (lingkup RW) */
        for (var r = 0; r < noRT.options.length; r++) {
            var optRT = noRT.options[r];
            if (optRT.value === '0') {
                optRT.hidden = !isMusrenbang;
                optRT.disabled = !isMusrenbang;
            }
        }
        if (!isMusrenbang && noRT.value === '0') noRT.value = '';

        formNihil.style.display = (isRT || isMusrenbang) ? '' : 'none';
        nihil.checked = false;
        if (formRT.parentNode) {
            if (isRT) {
                formRT.parentNode.insertBefore(formNihil, formRT.nextSibling);
            } else {
                formRT.parentNode.insertBefore(formNihil, formRT);
            }
        }
        applyNihil();
        updateNihilVisibility();

        perangkat.disabled = true;
        perangkat.value = '';
        uraianInput.value = '';
        uraianInput.disabled = true;
        uraianList.innerHTML = '';
        usulanId.value = '';

        updateDetail();
        sisaAnggaran.style.display = 'none';
        sisaAnggaran.textContent = '';
        loadPerangkat();
        updateSteps();
    });

    /* ================================================
       SISA ANGGARAN
    ================================================ */
    function updateSisaAnggaran() {
        if (!sisaAnggaran) return;
        sisaAnggaran.style.display = 'none';
        sisaAnggaran.textContent = '';
        currentSisa = null;
        updateProyeksi();
        if (typeof fetch !== 'function' || typeof Intl === 'undefined') return;
        var selectedJenis = jenis.value;
        var selectedPerangkat = perangkat.value;
        if (!selectedJenis || !selectedPerangkat) return;
        var url = 'get_sisa_anggaran.php?jenis_usulan=' + encodeURIComponent(selectedJenis)
            + '&perangkat_daerah=' + encodeURIComponent(selectedPerangkat)
            + '&rw=' + encodeURIComponent(rwLogin)
            + '&no_rt=' + encodeURIComponent(noRT.value || 0);
        fetch(url)
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (jenis.value !== selectedJenis || perangkat.value !== selectedPerangkat || !d || !d.applies) return;
                var fmt = function(v) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(v); };
                if (selectedJenis === 'rt') {
                    sisaAnggaran.innerHTML = '<i class="fas fa-wallet"></i> Sisa anggaran untuk RT Berkelas adalah <strong>' + fmt(d.sisa) + '</strong>';
                } else {
                    sisaAnggaran.innerHTML = '<i class="fas fa-wallet"></i> Sisa anggaran ' + selectedPerangkat
                        + ': <strong>' + fmt(d.sisa) + '</strong> dari ' + fmt(d.limit);
                }
                sisaAnggaran.style.display = '';
                currentSisa = d.sisa;
                updateProyeksi();
            })
            .catch(function() {});
    }

    noRT.addEventListener('change', updateSisaAnggaran);
    noRT.addEventListener('change', updateNihilVisibility);

    /* ================================================
       NIHIL
    ================================================ */
    function updateNihilVisibility() {
        if (!formNihil) return;
        var selectedJenis = jenis.value;
        var selectedRT = noRT.value;
        if (selectedJenis !== 'rt' && selectedJenis !== 'musrenbang') {
            formNihil.style.display = 'none';
            return;
        }
        if (selectedRT === '' || typeof fetch !== 'function') return;
        fetch('cek_usulan.php?jenis_usulan=' + encodeURIComponent(selectedJenis)
            + '&no_rt=' + encodeURIComponent(selectedRT)
            + '&rw=' + encodeURIComponent(rwLogin))
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (jenis.value !== selectedJenis || noRT.value !== selectedRT) return;
                if (d && d.has_usulan) {
                    formNihil.style.display = 'none';
                    nihil.checked = false;
                    applyNihil();
                } else {
                    formNihil.style.display = '';
                }
            })
            .catch(function() {});
    }

    function applyNihil() {
        var on = nihil.checked;
        sectionDetail.style.display = on ? 'none' : '';
        sectionLokasi.style.display = on ? 'none' : '';
        updateSteps();
    }
    nihil.addEventListener('change', applyNihil);

    /* ================================================
       PERANGKAT DAERAH
    ================================================ */
    perangkat.addEventListener('change', function() {
        uraianInput.disabled = true;
        uraianInput.value = '';
        uraianList.innerHTML = '';
        usulanId.value = '';
        updateDetail();

        updateSisaAnggaran();

        if (!perangkat.value) {
            uraianInput.disabled = true;
            return;
        }

        var selectedJenis = jenis.value;
        var selectedPerangkat = perangkat.value;
        var url = 'get_uraian.php?perangkat_daerah=' + encodeURIComponent(selectedPerangkat)
            + '&jenis_usulan=' + encodeURIComponent(selectedJenis);
        fetch(url)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (jenis.value !== selectedJenis || perangkat.value !== selectedPerangkat) return;
                uraianList.innerHTML = '';
                data.forEach(function(item) {
                    var opt = document.createElement('option');
                    opt.value = item.uraian;
                    opt.dataset.id = item.id;
                    uraianList.appendChild(opt);
                });
                uraianInput.disabled = false;
                if (data.length === 0) {
                    showToast('Tidak ada uraian untuk perangkat daerah ini', 'info');
                }
            })
            .catch(function() {
                showToast('Gagal memuat uraian', 'error');
            });
    });

    /* ================================================
       URAIAN SELECTED
    ================================================ */
    uraianInput.addEventListener('change', function() {
        usulanId.value = '';

        for (var i = 0; i < uraianList.options.length; i++) {
            var o = uraianList.options[i];
            if (o.value === uraianInput.value) {
                usulanId.value = o.dataset.id;
                break;
            }
        }

        if (!usulanId.value) {
            definisi.textContent = '';
            satuan.value = '';
            hargaInput.value = '';
            hargaNumeric = 0;
            volumeInput.value = '';
            subtotalInput.value = '';
            updateProyeksi();
            updateSteps();
            return;
        }

        var selectedId = usulanId.value;
        var selectedJenis = jenis.value;
        fetch('get_detail.php?id=' + selectedId + '&jenis_usulan=' + encodeURIComponent(selectedJenis))
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (jenis.value !== selectedJenis || usulanId.value !== selectedId) return;
                if (!d) {
                    usulanId.value = '';
                    updateDetail();
                    return;
                }
                definisi.textContent = d.definisi || '';
                satuan.value = d.satuan || '';
                hargaNumeric = d.harga || 0;
                hargaInput.value = hargaNumeric
                    ? 'Rp ' + new Intl.NumberFormat('id-ID').format(hargaNumeric)
                    : '';
                volumeInput.value = '';
                subtotalInput.value = '';
                updateProyeksi();
                updateSteps();
            })
            .catch(function() {
                showToast('Gagal memuat detail usulan', 'error');
            });
    });

    /* ================================================
       SUBTOTAL
    ================================================ */
    volumeInput.addEventListener('input', function() {
        var vol = parseInt(volumeInput.value || 0, 10);
        var sub = hargaNumeric * vol;
        subtotalInput.value = sub
            ? 'Rp ' + new Intl.NumberFormat('id-ID').format(sub)
            : '';
        updateProyeksi();
    });

    function updateProyeksi() {
        if (!proyeksiSisa) return;
        var vol = parseInt(volumeInput.value || 0, 10) || 0;
        var sub = hargaNumeric * vol;
        if (currentSisa === null || !sub || typeof Intl === 'undefined') {
            proyeksiSisa.style.display = 'none';
            proyeksiSisa.textContent = '';
            return;
        }
        var sisa = currentSisa - sub;
        var txt = (sisa < 0 ? '-Rp ' : 'Rp ') + new Intl.NumberFormat('id-ID').format(Math.abs(sisa));
        proyeksiSisa.innerHTML = '<i class="fas fa-chart-line"></i> Sisa biaya proyeksi: <strong>' + txt + '</strong>';
        proyeksiSisa.style.display = '';
    }

    /* ================================================
       CHARACTER COUNTERS
    ================================================ */
    function initCharCount(textarea, counter) {
        textarea.addEventListener('input', function() {
            var len = textarea.value.length;
            var max = textarea.getAttribute('maxlength');
            counter.textContent = len + ' / ' + max;
            counter.classList.remove('warning', 'over');
            if (len > max * 0.85) counter.classList.add('warning');
            if (len >= parseInt(max)) counter.classList.add('over');
        });
    }
    initCharCount(permasalahan, document.getElementById('permasalahanCount'));
    initCharCount(kelompok, document.getElementById('kelompokCount'));
    initCharCount(alamat, document.getElementById('alamatCount'));

    /* ================================================
       FILE UPLOAD
    ================================================ */
    function handleFiles(files) {
        for (var i = 0; i < files.length; i++) {
            if (uploadedFiles.length >= 5) {
                showToast('Maksimal 5 file', 'error');
                break;
            }
            if (!files[i].type.match('image.*')) {
                showToast('Hanya file gambar yang diizinkan', 'error');
                continue;
            }
            uploadedFiles.push(files[i]);
            showPreview(files[i]);
        }
        rebuildFileList();
        updateFileArea();
    }

    function showPreview(file) {
        var reader = new FileReader();
        var item = document.createElement('div');
        item.className = 'file-preview-item';

        var img = document.createElement('img');
        var rm = document.createElement('button');
        rm.className = 'remove-file';
        rm.innerHTML = '<i class="fas fa-xmark"></i>';
        rm.type = 'button';
        rm.addEventListener('click', function(e) {
            e.stopPropagation();
            var idx = uploadedFiles.indexOf(file);
            if (idx > -1) uploadedFiles.splice(idx, 1);
            item.remove();
            updateFileArea();
            rebuildFileList();
        });

        reader.onload = function(e) { img.src = e.target.result; };
        reader.readAsDataURL(file);

        item.appendChild(img);
        item.appendChild(rm);
        filePreview.appendChild(item);
    }

    function rebuildFileList() {
        var dt = new DataTransfer();
        uploadedFiles.forEach(function(f) { dt.items.add(f); });
        fileInput.files = dt.files;
    }

    function updateFileArea() {
        fileArea.classList.toggle('has-files', uploadedFiles.length > 0);
        var t = fileArea.querySelector('.upload-text');
        if (uploadedFiles.length > 0) {
            t.textContent = uploadedFiles.length + ' file dipilih';
        } else {
            t.textContent = 'Klik atau seret gambar ke sini';
        }
    }

    fileArea.addEventListener('click', function() { fileInput.click(); });

    fileInput.addEventListener('change', function() {
        handleFiles(fileInput.files);
    });

    /* drag & drop */
    fileArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        fileArea.classList.add('dragover');
    });
    fileArea.addEventListener('dragleave', function() {
        fileArea.classList.remove('dragover');
    });
    fileArea.addEventListener('drop', function(e) {
        e.preventDefault();
        fileArea.classList.remove('dragover');
        handleFiles(e.dataTransfer.files);
    });

    /* ================================================
       FORM SUBMIT
    ================================================ */
    var submitting = false;
    mainForm.addEventListener('submit', function(e) {
        if (submitting) { e.preventDefault(); return; }
        var errors = [];

        if (!jenis.value) errors.push('Pilih jenis usulan');
        if ((jenis.value === 'rt' || jenis.value === 'musrenbang') && noRT.value === '') errors.push('Pilih nomor RT');
        if (!nihil.checked) {
            if (!perangkat.value) errors.push('Pilih perangkat daerah');
            if (!usulanId.value) errors.push('Pilih uraian usulan');
            if (!volumeInput.value || parseInt(volumeInput.value) < 1) errors.push('Isi volume');
            if (!permasalahan.value.trim()) errors.push('Isi permasalahan');
            if (!kelompok.value.trim()) errors.push('Isi kelompok sasaran');
            if (!alamat.value.trim()) errors.push('Isi alamat lokasi');
        }

        if (errors.length > 0) {
            e.preventDefault();
            showToast('⚠ ' + errors.join(', '), 'error');

            /* scroll to first error */
            var fieldMap = {
                'Pilih jenis usulan': jenis,
                'Pilih nomor RT': noRT,
                'Pilih perangkat daerah': perangkat,
                'Pilih uraian usulan': uraianInput,
                'Isi volume': volumeInput,
                'Isi permasalahan': permasalahan,
                'Isi kelompok sasaran': kelompok,
                'Isi alamat lokasi': alamat
            };
            for (var i = 0; i < errors.length; i++) {
                var el = fieldMap[errors[i]];
                if (el) { el.focus(); break; }
            }
            return;
        }

        /* loading state */
        submitting = true;
        btnSubmit.classList.add('loading');
        btnSubmit.disabled = true;
    });

    if (typeof window !== 'undefined' && window.addEventListener) {
        window.addEventListener('pageshow', function() {
            submitting = false;
            btnSubmit.classList.remove('loading');
            btnSubmit.disabled = false;
        });
    }

    /* ================================================
       INIT
    ================================================ */
    loadPerangkat();
    updateSteps();

})();
</script>

</body>
</html>
