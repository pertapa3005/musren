<?php
// Jalankan: C:/xampp/php/php.exe tests/deadline_test.php
// Menggunakan database sementara, tidak mengubah data aplikasi.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../deadline.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function checkDeadline(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: $message", PHP_EOL;
}

$database = 'musren_deadline_test_' . bin2hex(random_bytes(8));
$conn->query("CREATE DATABASE `$database`");
try {
    $conn->select_db($database);
    checkDeadline(proposalDeadline($conn) === null, 'Tabel belum ada: deadline kosong tanpa fatal error');
    checkDeadline($conn->query("SHOW TABLES LIKE 'simpan_settings'")->num_rows === 1, 'Tabel settings dibuat otomatis');
    checkDeadline(!proposalsClosed(null), 'Tanpa deadline: usulan tetap dibuka');

    $conn->query("INSERT INTO simpan_settings (setting_key, setting_value) VALUES ('proposal_deadline', '2000-01-01 23:59:59')");
    $deadline = proposalDeadline($conn);
    checkDeadline($deadline->format('Y-m-d H:i:s') === '2000-01-01 23:59:59', 'Deadline tersimpan tidak tertimpa inisialisasi');
    checkDeadline($deadline->getTimezone()->getName() === 'Asia/Jakarta', 'Deadline menggunakan WIB');
    checkDeadline(proposalsClosed($deadline), 'Deadline lampau: usulan ditutup');

    $conn->query("UPDATE simpan_settings SET setting_value='2999-01-01 23:59:59' WHERE setting_key='proposal_deadline'");
    checkDeadline(!proposalsClosed(proposalDeadline($conn)), 'Deadline mendatang: usulan dibuka');
    $conn->query("UPDATE simpan_settings SET setting_value='' WHERE setting_key='proposal_deadline'");
    checkDeadline(proposalDeadline($conn) === null, 'Deadline dapat dikosongkan');
} finally {
    $conn->query("DROP DATABASE `$database`");
    $conn->close();
}
