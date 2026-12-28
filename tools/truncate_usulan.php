<?php
/**
 * Kosongkan tabel usulan_warga dan usulan_warga_gambar.
 * Dijalankan oleh cron /etc/cron.d/simpan-truncate-usulan (2 Januari 00:00).
 */
$configPath = '/etc/simpan/database.php';
$dbConfig = is_readable($configPath) ? require $configPath : [];

$conn = new mysqli(
    $dbConfig['host'] ?? 'localhost',
    $dbConfig['user'] ?? 'root',
    $dbConfig['password'] ?? '',
    $dbConfig['database'] ?? 'musren'
);
if ($conn->connect_error) {
    fwrite(STDERR, date('c') . " Koneksi gagal: " . $conn->connect_error . PHP_EOL);
    exit(1);
}

$conn->query('SET FOREIGN_KEY_CHECKS = 0');
$ok = $conn->query('TRUNCATE TABLE usulan_warga_gambar')
    && $conn->query('TRUNCATE TABLE usulan_warga');
$conn->query('SET FOREIGN_KEY_CHECKS = 1');

if (!$ok) {
    fwrite(STDERR, date('c') . " Truncate gagal: " . $conn->error . PHP_EOL);
    exit(1);
}

echo date('c') . " Tabel usulan_warga dan usulan_warga_gambar sudah dikosongkan." . PHP_EOL;
