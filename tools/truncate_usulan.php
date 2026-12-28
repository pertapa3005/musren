<?php
/**
 * Reset tahunan: backup xlsx, hapus file xlsx dan gambar upload, lalu kosongkan
 * tabel usulan_warga, usulan_warga_gambar, dan usulan_nihil.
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

$backupDir = '/home/pertapa/simpan/coba_usulan';
if (!is_dir($backupDir) && !mkdir($backupDir, 0775, true)) {
    fwrite(STDERR, date('c') . " Folder backup gagal dibuat: $backupDir" . PHP_EOL);
    exit(1);
}

// 1. Backup lalu hapus file xlsx hasil generate
$xlsxDirs = ['/home/pertapa/simpan', '/var/www/simpan'];
$backedUp = 0;
$deletedXlsx = 0;
foreach ($xlsxDirs as $dir) {
    foreach (glob($dir . '/*.xlsx') ?: [] as $file) {
        $target = $backupDir . '/' . basename($file);
        if (copy($file, $target)) {
            $backedUp++;
            if (unlink($file)) {
                $deletedXlsx++;
            }
        }
    }
}

// 2. Hapus file gambar upload
$deletedImages = 0;
foreach (glob(__DIR__ . '/../uploads/*') ?: [] as $file) {
    if (is_file($file) && unlink($file)) {
        $deletedImages++;
    }
}

// 3. Kosongkan tabel
$conn->query('SET FOREIGN_KEY_CHECKS = 0');
$ok = $conn->query('TRUNCATE TABLE usulan_warga_gambar')
    && $conn->query('TRUNCATE TABLE usulan_warga')
    && $conn->query('TRUNCATE TABLE usulan_nihil');
$conn->query('SET FOREIGN_KEY_CHECKS = 1');

if (!$ok) {
    fwrite(STDERR, date('c') . " Truncate gagal: " . $conn->error . PHP_EOL);
    exit(1);
}

echo date('c') . " Selesai: backup $backedUp xlsx, hapus $deletedXlsx xlsx, hapus $deletedImages gambar, tabel usulan_warga, usulan_warga_gambar, dan usulan_nihil dikosongkan." . PHP_EOL;
