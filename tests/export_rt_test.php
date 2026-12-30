<?php
// Jalankan: php tests/export_rt_test.php [direktori output sementara]
// Fixture menggunakan TEMPORARY TABLE pada koneksi ini; data asli tidak diubah.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../koneksi.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

function checkExport(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
    echo "PASS: $message", PHP_EOL;
}

$output = $argv[1] ?? sys_get_temp_dir() . '/simpan-export-rt-test';
if (!is_dir($output)) mkdir($output, 0700, true);
foreach (['usulan_warga', 'usulan_musrenbang'] as $table) {
    $ddl = $conn->query("SHOW CREATE TABLE `$table`")->fetch_row()[1];
    $conn->query(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $ddl));
}
$conn->query('CREATE TEMPORARY TABLE usulan_warga_gambar (id INT AUTO_INCREMENT PRIMARY KEY, usulan_warga_id INT, nama_file VARCHAR(255))');
$conn->query("INSERT INTO usulan_musrenbang (id,uraian,satuan,harga,tipe,perangkat_daerah) VALUES
    (1,'Pavingisasi K175','m2',100000,'RTB','Dinas Pekerjaan Umum'),
    (2,'Gorong-gorong Tipe I','m',200000,'RTB','Dinas Pekerjaan Umum')");
$conn->query("INSERT INTO usulan_warga (id,jenis_usulan,rw,no_rt,usulan_id,perangkat_daerah,permasalahan,volume,subtotal,kelompok_sasaran,alamat,is_deleted) VALUES
    (1,'rt',1,1,1,'Dinas Pekerjaan Umum','Paving rusak',2.5,1,'Warga sekitar jalan','Jl. Contoh RT 01 RW 01, Pandanwangi',0),
    (2,'rt',1,1,2,'Dinas Pekerjaan Umum','P2 Banjir',3,1,'Warga terdampak banjir','Jl. Contoh II RT 01 RW 01, Pandanwangi',0),
    (3,'rt',1,2,1,'Dinas Pekerjaan Umum','RT lain',1,100000,'Warga lain','Alamat lain',0),
    (4,'rt',1,1,1,'Dinas Pekerjaan Umum','Sudah dihapus',1,100000,'Warga lain','Alamat lain',1),
    (5,'musrenbang',1,1,1,'Dinas Pekerjaan Umum','Bukan RTB',1,100000,'Warga lain','Alamat lain',0)");
// Dua foto untuk satu usulan tidak boleh menggandakan baris maupun total.
$conn->query("INSERT INTO usulan_warga_gambar (usulan_warga_id,nama_file) VALUES (1,'missing-fixture-1.png'), (1,'missing-fixture-2.png')");
session_start();
$_SESSION = ['login'=>true, 'rw'=>1];
$_GET = ['rt'=>1];
session_write_close();
chdir($output);
ob_start();
require __DIR__ . '/../export_excel.php';
$bytes = ob_get_clean();
file_put_contents($output . '/RT_Berkelas_RW1_RT1.xlsx', $bytes);
$book = IOFactory::load($output . '/RT_Berkelas_RW1_RT1.xlsx');
checkExport($book->getSheetCount() === 1, 'Hanya satu sheet rekap, bukan per-usulan dan Form 1.4');
$sheet = $book->getSheet(0);
checkExport($sheet->getTitle() === 'Form 1.3', 'Nama sheet Form 1.3');
checkExport($sheet->getHighestColumn() === 'K', 'Tepat 11 kolom A:K');
checkExport($sheet->getCell('A1')->getValue() === 'Form 1.3 (Lampiran Berita Acara Rembug RT)', 'Judul lampiran sesuai contoh');
checkExport($sheet->getCell('A2')->getValue() === "REKAPITULASI DAFTAR USULAN\nRT BERKELAS", 'Judul rekap RT Berkelas');
checkExport($sheet->getCell('K10')->getValue() === '(11)', 'Penomoran 11 kolom');
checkExport($sheet->getCell('B11')->getValue() === 'P1 Paving rusak', 'Prioritas tanpa kode #RT');
checkExport($sheet->getCell('B12')->getValue() === 'P2 Banjir', 'Prioritas lama tidak digandakan');
checkExport($sheet->getCell('H11')->getValue() === 'Warga sekitar jalan', 'Kelompok sasaran dari data usulan');
checkExport($sheet->getCell('D11')->getValue() == 2.5, 'Volume pecahan dipertahankan');
checkExport($sheet->getCell('G11')->getCalculatedValue() == 250000, 'Subtotal = volume x harga kamus');
checkExport($sheet->getCell('G12')->getCalculatedValue() == 600000, 'Subtotal kedua benar');
checkExport($sheet->getCell('A13')->getValue() === 'Total Biaya', 'Satu baris per usulan meskipun foto lebih dari satu');
checkExport($sheet->getCell('G13')->getCalculatedValue() == 850000, 'Total tidak menggandakan foto dan tidak memakai subtotal lama');
$text = json_encode($sheet->toArray());
foreach (['#RT','Form 1.4','Sudah dihapus','RT lain','Bukan RTB'] as $forbidden) {
    checkExport(strpos($text, $forbidden) === false, "Tidak memuat $forbidden");
}
foreach (['Ketua RT 01','Sekretaris RT 01','Ketua RW 01','Mengetahui dan menyetujui:','Nama','Alamat','Tanda Tangan','5.'] as $label) {
    checkExport(strpos($text, $label) !== false, "Blok tanda tangan memuat $label");
}
checkExport($sheet->getPageSetup()->getOrientation() === 'landscape', 'Cetak landscape');
checkExport($sheet->getPageSetup()->getFitToWidth() === 1, 'Lebar cetak satu halaman');
checkExport($sheet->getPageSetup()->getRowsToRepeatAtTop() === [9,10], 'Header diulang pada halaman lanjutan');
echo 'OUTPUT: ', $output . '/RT_Berkelas_RW1_RT1.xlsx', PHP_EOL;
