<?php
$configPath = '/etc/simpan/database.php';
$dbConfig = is_readable($configPath) ? require $configPath : [];
$conn = new mysqli(
    $dbConfig['host'] ?? 'localhost',
    $dbConfig['user'] ?? 'root',
    $dbConfig['password'] ?? '',
    $dbConfig['database'] ?? 'musren'
);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>
