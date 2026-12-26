<?php
session_start();

require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

/* ======================================================
   VALIDASI LOGIN
====================================================== */
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || !isset($_SESSION['rw'])) {
    die("Akses ditolak");
}

$rw = (int) $_SESSION['rw'];
$rt = isset($_GET['rt']) ? (int) $_GET['rt'] : 0;
if ($rt <= 0) die("RT tidak valid");

/* ======================================================
   KONEKSI DATABASE
====================================================== */
require_once __DIR__ . '/koneksi.php';

/* ======================================================
   HELPER
====================================================== */
function borderAll($sheet, $range)
{
    $sheet->getStyle($range)
        ->getBorders()
        ->getAllBorders()
        ->setBorderStyle(Border::BORDER_THIN);
}

/* ======================================================
   QUERY DATA
====================================================== */
$sql = "
SELECT
    uw.id,
    uw.permasalahan,
    uw.kelompok_sasaran,
    uw.alamat,
    uw.volume,
    uw.subtotal,
    uw.perangkat_daerah,
    um.uraian,
    um.satuan,
    um.harga,
    ug.nama_file
FROM usulan_warga uw
JOIN usulan_musrenbang um ON um.id = uw.usulan_id
LEFT JOIN usulan_warga_gambar ug ON ug.usulan_warga_id = uw.id
WHERE uw.jenis_usulan = 'rt'
AND uw.is_deleted = 0
AND uw.rw = ?
AND uw.no_rt = ?
ORDER BY uw.id ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $rw, $rt);
$stmt->execute();
$res = $stmt->get_result();
$nihil = ($res->num_rows === 0);

/* ======================================================
   SIAPKAN DATA
====================================================== */
$data = [];
while ($r = $res->fetch_assoc()) {
    if (!isset($data[$r['id']])) {
        $data[$r['id']] = $r;
        $data[$r['id']]['gambar'] = [];
    }
    if (!empty($r['nama_file'])) {
        $data[$r['id']]['gambar'][] = $r['nama_file'];
    }
}
$stmt->close();

/* ======================================================
   SPREADSHEET
====================================================== */
$spreadsheet = new Spreadsheet();
$spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

/* ======================================================
   FORM 1.3 — REKAPITULASI (1 SHEET, SEMUA USULAN RT)
====================================================== */
$sheetR = $spreadsheet->getActiveSheet();
$sheetR->setTitle("Form 1.3");
$sheetR->setShowGridlines(false);

$sheetR->mergeCells("A1:K1");
$sheetR->setCellValue("A1", "Form 1.3 (Lampiran Berita Acara Rembug RT)");
$sheetR->getStyle("A1")->getFont()->setBold(true);
$sheetR->mergeCells("A2:K2");
$sheetR->setCellValue("A2", "REKAPITULASI DAFTAR USULAN\nRT BERKELAS");
$sheetR->getStyle("A2")->getFont()->setBold(true)->setSize(12);
$sheetR->getStyle("A2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
$sheetR->getRowDimension(1)->setRowHeight(22);
$sheetR->getRowDimension(2)->setRowHeight(38);

$sheetR->mergeCells("A3:B3");
$sheetR->mergeCells("C3:D3");
$sheetR->setCellValue("A3", "RT : " . sprintf("%02d", $rt));
$sheetR->setCellValue("C3", "RW : " . sprintf("%02d", $rw));
foreach ([4, 5, 6] as $identityRow) $sheetR->mergeCells("A$identityRow:E$identityRow");
$sheetR->setCellValue("A4", "Kelurahan : Pandanwangi");
$sheetR->setCellValue("A5", "Kecamatan : Blimbing");
$sheetR->setCellValue("A6", "Kota : Kota Malang");

/* HEADER */
$h = 9;
$sheetR->fromArray([
    "No.\n(Prioritas)", "Permasalahan", "Uraian Usulan", "Volume", "Satuan",
    "Harga per Satuan", "Subtotal Biaya", "Kelompok Sasaran",
    "Alamat Lengkap/Lokasi", "Perangkat Daerah Pengampu", "Keterangan"
], null, "A$h");

$sheetR->fromArray(
    ["(1)", "(2)", "(3)", "(4)", "(5)", "(6)", "(7)", "(8)", "(9)", "(10)", "(11)"],
    null, "A" . ($h + 1)
);

$sheetR->getStyle("A$h:K" . ($h + 1))->getFont()->setBold(true);
$sheetR->getStyle("A$h:K" . ($h + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
$sheetR->getStyle("A$h:K" . ($h + 1))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
$sheetR->getRowDimension($h)->setRowHeight(48);
$sheetR->getRowDimension($h + 1)->setRowHeight(18);

/* DATA */
$row = $h + 2;
$no = 1;

if ($nihil) {
    $sheetR->setCellValue("A$row", 1);
    $sheetR->mergeCells("B$row:K$row");
    $sheetR->setCellValue("B$row", 'NIHIL — Tidak ada usulan');
    $sheetR->getStyle("A$row:K$row")->getFont()->setBold(true);
    $sheetR->getStyle("B$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheetR->getStyle("A$row:K$row")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    $sheetR->getRowDimension($row)->setRowHeight(30);
    $row++;
}

foreach ($data as $r) {

    // Kode wilayah + prioritas pada kolom Permasalahan; jangan menggandakan awalan lama.
    $permasalahan = preg_replace('/^(?:#RT\d+RW\d+_)?P\d+\s+/i', '', trim($r['permasalahan']));
    $uraian = preg_replace('/^#RTB_/i', '', trim($r['uraian']));
    $sheetR->fromArray([
        $no,
        sprintf("RT%03d RW%03d_P%d %s", $rt, $rw, $no, $permasalahan),
        "#RTB_" . $uraian,
        (float) $r['volume'],
        $r['satuan'],
        (float) $r['harga'],
        "=D{$row}*F{$row}",
        $r['kelompok_sasaran'] ?? '',
        $r['alamat'],
        $r['perangkat_daerah'],
        ""
    ], null, "A$row");

    $sheetR->getStyle("A$row:K$row")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
    $sheetR->getStyle("A$row:A$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheetR->getStyle("D$row:G$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $lines = 1;
    foreach (['B' => 22, 'C' => 26, 'H' => 18, 'I' => 24, 'J' => 23] as $column => $chars) {
        $text = (string) $sheetR->getCell("$column$row")->getValue();
        $wrappedLines = 0;
        foreach (explode("\n", $text) as $line) $wrappedLines += max(1, (int) ceil(mb_strlen($line) / $chars));
        $lines = max($lines, $wrappedLines);
    }
    $height = max(54, $lines * 15 + 8);
    $imageOffset = 4;
    foreach (array_unique($r['gambar']) as $filename) {
        $path = __DIR__ . '/uploads/' . basename($filename);
        if (is_file($path) && @getimagesize($path) !== false) {
            $img = new Drawing();
            $img->setPath($path);
            $img->setWidthAndHeight(115, 75);
            $img->setCoordinates("K$row");
            $img->setOffsetX(4)->setOffsetY($imageOffset);
            $img->setWorksheet($sheetR);
            $imageOffset += $img->getHeight() + 6;
        }
    }
    $sheetR->getRowDimension($row)->setRowHeight(max($height, $imageOffset * 0.75 + 4));
    $row++;
    $no++;
}

$sheetR->getStyle("F" . ($h + 2) . ":G" . ($row - 1))
    ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);

borderAll($sheetR, "A$h:K" . ($row - 1));

/* TOTAL */
$sheetR->mergeCells("A$row:F$row");
$sheetR->setCellValue("A$row", "Total Biaya");
$sheetR->setCellValue("G$row", '=SUM(G' . ($h + 2) . ':G' . ($row - 1) . ')');
$sheetR->getStyle("A$row:G$row")->getFont()->setBold(true);
$sheetR->getStyle("A$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheetR->getStyle("G$row")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
$sheetR->getRowDimension($row)->setRowHeight(22);
borderAll($sheetR, "A$row:K$row");

/* TANDA TANGAN DAN PERSETUJUAN SESUAI FORM 1.3 */
$ttd = $row + 3;
$sheetR->setCellValue("B$ttd", "Ketua RT " . sprintf("%02d", $rt));
$sheetR->mergeCells("D$ttd:F$ttd");
$sheetR->setCellValue("D$ttd", "Sekretaris RT " . sprintf("%02d", $rt));
$sheetR->getStyle("B$ttd:F$ttd")->getFont()->setBold(true);
$sheetR->setCellValue("B" . ($ttd + 4), "(....................)");
$sheetR->mergeCells('D' . ($ttd + 4) . ':F' . ($ttd + 4));
$sheetR->setCellValue("D" . ($ttd + 4), "(....................)");

$sheetR->mergeCells("G$ttd:K$ttd");
$sheetR->setCellValue("G$ttd", "Malang, ................................");
$sheetR->mergeCells('G' . ($ttd + 1) . ':K' . ($ttd + 1));
$sheetR->setCellValue("G" . ($ttd + 1), "Mengetahui dan menyetujui:");
$sheetR->mergeCells('G' . ($ttd + 2) . ':H' . ($ttd + 2));
$sheetR->mergeCells('I' . ($ttd + 2) . ':J' . ($ttd + 2));
$sheetR->setCellValue("G" . ($ttd + 2), "Nama");
$sheetR->setCellValue("I" . ($ttd + 2), "Alamat");
$sheetR->setCellValue("K" . ($ttd + 2), "Tanda Tangan");

for ($i = 1; $i <= 5; $i++) {
    $approvalRow = $ttd + 2 + $i;
    $sheetR->mergeCells("G$approvalRow:H$approvalRow");
    $sheetR->mergeCells("I$approvalRow:J$approvalRow");
    $sheetR->setCellValue("G$approvalRow", "$i. ................................");
    $sheetR->setCellValue("I$approvalRow", "................................................");
    $sheetR->setCellValue("K$approvalRow", "........................");
    $sheetR->getRowDimension($approvalRow)->setRowHeight(22);
}

foreach ([$ttd + 6, $ttd + 7, $ttd + 11] as $signatureRow) $sheetR->mergeCells("B$signatureRow:F$signatureRow");
$sheetR->setCellValue("B" . ($ttd + 6), "Mengetahui");
$sheetR->setCellValue("B" . ($ttd + 7), "Ketua RW " . sprintf("%02d", $rw));
$sheetR->getStyle('B' . ($ttd + 7))->getFont()->setBold(true);
$sheetR->setCellValue("B" . ($ttd + 11), "(................................)");
$sheetR->getStyle('B' . ($ttd + 6) . ':F' . ($ttd + 11))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

/* LEBAR KOLOM DAN PENGATURAN CETAK */
$sheetR->getColumnDimension('A')->setWidth(10);
$sheetR->getColumnDimension('B')->setWidth(25);
$sheetR->getColumnDimension('C')->setWidth(30);
$sheetR->getColumnDimension('D')->setWidth(8);
$sheetR->getColumnDimension('E')->setWidth(10);
$sheetR->getColumnDimension('F')->setWidth(16);
$sheetR->getColumnDimension('G')->setWidth(16);
$sheetR->getColumnDimension('H')->setWidth(18);
$sheetR->getColumnDimension('I')->setWidth(30);
$sheetR->getColumnDimension('J')->setWidth(25);
$sheetR->getColumnDimension('K')->setWidth(20);
$sheetR->freezePane('D11');
$sheetR->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
    ->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToPage(true)->setFitToWidth(1)->setFitToHeight(0)
    ->setRowsToRepeatAtTopByStartAndEnd(9, 10)->setPrintArea('A1:K' . ($ttd + 11));
$sheetR->getPageMargins()->setTop(0.3)->setBottom(0.3)->setLeft(0.25)->setRight(0.25);

/* ======================================================
   SIMPAN FILE
====================================================== */
$filename = "RT_Berkelas_RW{$rw}_RT{$rt}.xlsx";
$writer = new Xlsx($spreadsheet);
$writer->save($filename);

$conn->close();

echo "<h3>Export Berhasil</h3><a href='$filename'>⬇ Download Excel</a>";
