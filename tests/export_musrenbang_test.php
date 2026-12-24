<?php
// php tests/export_musrenbang_test.php [direktori output]
// Fixture hanya di TEMPORARY TABLE, tidak mengubah data aplikasi.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../koneksi.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if (($argv[1] ?? '') === '--fixture') {
    foreach (['usulan_warga', 'usulan_musrenbang'] as $table) {
        $ddl = $conn->query("SHOW CREATE TABLE `$table`")->fetch_row()[1];
        $conn->query(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $ddl));
    }
    $conn->query('CREATE TEMPORARY TABLE usulan_warga_gambar (id INT AUTO_INCREMENT PRIMARY KEY, usulan_warga_id INT, nama_file VARCHAR(255))');
    $conn->query("INSERT INTO usulan_musrenbang (id,uraian,satuan,harga,tipe,perangkat_daerah) VALUES
        (1,'Pavingisasi K175','m2',100000,'Musrenbang','Dinas Pekerjaan Umum'),
        (2,'Gorong-gorong Tipe I','m',200000,'Musrenbang','Kecamatan')");
    $conn->query("INSERT INTO usulan_warga (id,jenis_usulan,rw,no_rt,usulan_id,perangkat_daerah,permasalahan,volume,subtotal,kelompok_sasaran,alamat,is_deleted) VALUES
        (1,'musrenbang',1,0,1,'Dinas Pekerjaan Umum','Paving rusak',2.5,1,'Warga sekitar jalan','Jl. Contoh RT 01 RW 01, Pandanwangi',0),
        (2,'musrenbang',1,0,2,'Kecamatan','P2 Banjir',3,1,'Warga terdampak banjir','Jl. Contoh II RT 02 RW 01, Pandanwangi',0),
        (3,'musrenbang',2,0,1,'Dinas Pekerjaan Umum','RW lain',1,100000,'Warga lain','Alamat lain',0),
        (4,'musrenbang',1,0,1,'Dinas Pekerjaan Umum','Sudah dihapus',1,100000,'Warga lain','Alamat lain',1),
        (5,'rt',1,1,1,'Dinas Pekerjaan Umum','Bukan Musrenbang',1,100000,'Warga lain','Alamat lain',0)");
    $conn->query("INSERT INTO usulan_warga_gambar (usulan_warga_id,nama_file) VALUES (1,'missing-fixture-1.png'), (1,'missing-fixture-2.png')");
    session_start();
    $_SESSION = ['login'=>true, 'rw'=>1];
    session_write_close();
    if (($argv[2] ?? '') === 'preview') {
        chdir(dirname(__DIR__));
        require __DIR__ . '/../preview_musrenbang.php';
    } else {
        require __DIR__ . '/../export_excel_musrenbang.php';
    }
    exit;
}

function checkMusrenbang(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
    echo "PASS: $message", PHP_EOL;
}
function runFixture(string $mode): string {
    $p = proc_open([PHP_BINARY, __FILE__, '--fixture', $mode], [1=>['pipe','w'], 2=>['pipe','w']], $pipes);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    if (proc_close($p) !== 0 || $err !== '') throw new RuntimeException($err);
    return $out;
}
$output = $argv[1] ?? sys_get_temp_dir() . '/simpan-form23-test';
if (!is_dir($output)) mkdir($output, 0700, true);
$file = $output . '/Contoh_Formulir_2.3_RW01.xlsx';
file_put_contents($file, runFixture('excel'));
$book = IOFactory::load($file);
checkMusrenbang($book->getSheetCount() === 1, 'Satu sheet rekap seluruh OPD dan Kecamatan, tanpa Form 2.4/2.5');
$sheet = $book->getSheet(0);
checkMusrenbang($sheet->getTitle() === 'Form 2.3', 'Nama sheet Form 2.3');
checkMusrenbang($sheet->getCell('A1')->getValue() === 'Form 2.3 (Lampiran Berita Acara Rembug RW)', 'Nama formulir dan lampiran RW');
checkMusrenbang($sheet->getCell('A2')->getValue() === "REKAPITULASI DAFTAR USULAN\nMUSRENBANG", 'Judul sesuai contoh');
checkMusrenbang($sheet->getCell('A3')->getValue() === 'RW : 01', 'Identitas RW tanpa RT');
checkMusrenbang($sheet->getHighestColumn() === 'K' && $sheet->getCell('K10')->getValue() === '(11)', 'Sebelas kolom A:K');
checkMusrenbang($sheet->getCell('B11')->getValue() === 'P1 Paving rusak' && $sheet->getCell('B12')->getValue() === 'P2 Banjir', 'Prioritas P1/P2 tanpa penggandaan');
checkMusrenbang($sheet->getCell('H11')->getValue() === 'Warga sekitar jalan', 'Kelompok sasaran dari usulan');
checkMusrenbang($sheet->getCell('I12')->getValue() === 'Jl. Contoh II RT 02 RW 01, Pandanwangi', 'Alamat lengkap dipertahankan');
checkMusrenbang($sheet->getCell('J12')->getValue() === 'Kecamatan', 'Perangkat daerah di kolom 10');
checkMusrenbang($sheet->getCell('G11')->getCalculatedValue() == 250000 && $sheet->getCell('G12')->getCalculatedValue() == 600000, 'Subtotal volume x harga kamus, termasuk volume pecahan');
checkMusrenbang($sheet->getCell('A13')->getValue() === 'Total Biaya' && $sheet->getCell('G13')->getCalculatedValue() == 850000, 'Tidak ada baris/biaya ganda akibat banyak foto');
$text = json_encode($sheet->toArray());
foreach (['Form 2.4','Form 2.5','Ketua RT','RW lain','Sudah dihapus','Bukan Musrenbang','#RT'] as $label) checkMusrenbang(strpos($text, $label) === false, "Tidak memuat $label");
foreach (['Ketua RW 01','Sekretaris RW 01','Lurah Pandanwangi','Mengetahui dan menyetujui:','Nama','Alamat','Tanda Tangan','5.'] as $label) checkMusrenbang(strpos($text, $label) !== false, "Pengesahan: $label");
checkMusrenbang($sheet->getPageSetup()->getOrientation() === 'landscape' && $sheet->getPageSetup()->getFitToWidth() === 1, 'Cetak landscape selebar satu halaman');
checkMusrenbang($sheet->getPageSetup()->getRowsToRepeatAtTop() === [9,10], 'Header berulang untuk halaman lanjutan');
$preview = runFixture('preview');
checkMusrenbang(strpos($preview, 'Form 2.3') !== false && strpos($preview, 'Form 2.4') === false && strpos($preview, 'Form 2.5') === false, 'Preview memakai Form 2.3');
checkMusrenbang(strpos($preview, 'Sudah dihapus') === false && strpos($preview, 'RW lain') === false, 'Preview sama cakupannya dengan ekspor');
checkMusrenbang(strpos($preview, '250.000') !== false && strpos($preview, 'Pavingisasi K175') !== false, 'Preview menampilkan uraian dan biaya sesuai kamus');
echo 'OUTPUT: ', $file, PHP_EOL;
