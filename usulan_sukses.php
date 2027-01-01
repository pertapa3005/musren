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
