<?php
session_start();
ob_start();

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

function buildForm13Sheet($sheet, array $data, bool $nihil, int $rt, int $rw, string $jenis): void
{
    $isMusrenbang = ($jenis === 'musrenbang');

    $sheet->setTitle($isMusrenbang ? 'Form 1.3 Musrenbang' : 'Form 1.3');
    $sheet->setShowGridlines(false);

    $sheet->mergeCells("A1:K1");
    $sheet->setCellValue("A1", "Form 1.3 (Lampiran Berita Acara Rembug RT)");
    $sheet->getStyle("A1")->getFont()->setBold(true);
    $sheet->mergeCells("A2:K2");
    $sheet->setCellValue("A2", "REKAPITULASI DAFTAR USULAN\n" . ($isMusrenbang ? "MUSRENBANG" : "RT BERKELAS"));
    $sheet->getStyle("A2")->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle("A2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
    $sheet->getRowDimension(1)->setRowHeight(22);
    $sheet->getRowDimension(2)->setRowHeight(38);

    $sheet->mergeCells("A3:B3");
    $sheet->mergeCells("C3:D3");
    $sheet->setCellValue("A3", "RT : " . sprintf("%02d", $rt));
    $sheet->setCellValue("C3", "RW : " . sprintf("%02d", $rw));
    foreach ([4, 5, 6] as $identityRow) $sheet->mergeCells("A$identityRow:E$identityRow");
    $sheet->setCellValue("A4", "Kelurahan : Pandanwangi");
    $sheet->setCellValue("A5", "Kecamatan : Blimbing");
    $sheet->setCellValue("A6", "Kota : Kota Malang");

    /* HEADER */
    $h = 9;
    $sheet->fromArray([
        "No.\n(Prioritas)", "Permasalahan", "Uraian Usulan", "Volume", "Satuan",
        "Harga per Satuan", "Subtotal Biaya", "Kelompok Sasaran",
        "Alamat Lengkap/Lokasi", "Perangkat Daerah Pengampu", "Keterangan"
    ], null, "A$h");

    $sheet->fromArray(
        ["(1)", "(2)", "(3)", "(4)", "(5)", "(6)", "(7)", "(8)", "(9)", "(10)", "(11)"],
        null, "A" . ($h + 1)
    );

    $sheet->getStyle("A$h:K" . ($h + 1))->getFont()->setBold(true);
    $sheet->getStyle("A$h:K" . ($h + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
    $sheet->getStyle("A$h:K" . ($h + 1))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getRowDimension($h)->setRowHeight(48);
    $sheet->getRowDimension($h + 1)->setRowHeight(18);

    /* DATA */
    $row = $h + 2;
    $no = 1;

    if ($nihil) {
        $sheet->setCellValue("A$row", 1);
        $sheet->mergeCells("B$row:K$row");
        $sheet->setCellValue("B$row", 'NIHIL — Tidak ada usulan');
        $sheet->getStyle("A$row:K$row")->getFont()->setBold(true);
        $sheet->getStyle("B$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A$row:K$row")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension($row)->setRowHeight(30);
        $row++;
    }

    foreach ($data as $r) {
        $permasalahan = preg_replace('/^(?:#(?:RT\d+)?RW\d+_)?P\d+\s+/i', '', trim($r['permasalahan']));
        $uraian = preg_replace('/^#RTB_/i', '', trim($r['uraian']));

        if ($isMusrenbang) {
            $colPermasalahan = sprintf("P%d %s", $no, $permasalahan);
            $colUraian = $uraian;
        } else {
            $colPermasalahan = sprintf("RT%03d RW%03d_P%d %s", $rt, $rw, $no, $permasalahan);
            $colUraian = "#RTB_" . $uraian;
        }

        $sheet->fromArray([
            $no,
            $colPermasalahan,
            $colUraian,
            (float) $r['volume'],
            $r['satuan'],
            (float) $r['harga'],
            "=D{$row}*F{$row}",
            $r['kelompok_sasaran'] ?? '',
            $r['alamat'],
            $r['perangkat_daerah'],
            ""
        ], null, "A$row");

        $sheet->getStyle("A$row:K$row")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle("A$row:A$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D$row:G$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $lines = 1;
        foreach (['B' => 22, 'C' => 26, 'H' => 18, 'I' => 24, 'J' => 23] as $column => $chars) {
            $text = (string) $sheet->getCell("$column$row")->getValue();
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
                $img->setWorksheet($sheet);
                $imageOffset += $img->getHeight() + 6;
            }
        }
        $sheet->getRowDimension($row)->setRowHeight(max($height, $imageOffset * 0.75 + 4));
        $row++;
        $no++;
    }

    $sheet->getStyle("F" . ($h + 2) . ":G" . ($row - 1))
        ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);

    borderAll($sheet, "A$h:K" . ($row - 1));

    /* TOTAL */
    $sheet->mergeCells("A$row:F$row");
    $sheet->setCellValue("A$row", "Total Biaya");
    $sheet->setCellValue("G$row", '=SUM(G' . ($h + 2) . ':G' . ($row - 1) . ')');
    $sheet->getStyle("A$row:G$row")->getFont()->setBold(true);
    $sheet->getStyle("A$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $sheet->getStyle("G$row")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
    $sheet->getRowDimension($row)->setRowHeight(22);
    borderAll($sheet, "A$row:K$row");

    /* TANDA TANGAN DAN PERSETUJUAN SESUAI FORM 1.3 */
    $ttd = $row + 3;
    $sheet->setCellValue("B$ttd", "Ketua RT " . sprintf("%02d", $rt));
    $sheet->mergeCells("D$ttd:F$ttd");
    $sheet->setCellValue("D$ttd", "Sekretaris RT " . sprintf("%02d", $rt));
    $sheet->getStyle("B$ttd:F$ttd")->getFont()->setBold(true);
    $sheet->setCellValue("B" . ($ttd + 4), "(....................)");
    $sheet->mergeCells('D' . ($ttd + 4) . ':F' . ($ttd + 4));
    $sheet->setCellValue("D" . ($ttd + 4), "(....................)");

    $sheet->mergeCells("G$ttd:K$ttd");
    $sheet->setCellValue("G$ttd", "Malang, ................................");
    $sheet->mergeCells('G' . ($ttd + 1) . ':K' . ($ttd + 1));
    $sheet->setCellValue("G" . ($ttd + 1), "Mengetahui dan menyetujui:");
    $sheet->mergeCells('G' . ($ttd + 2) . ':H' . ($ttd + 2));
    $sheet->mergeCells('I' . ($ttd + 2) . ':J' . ($ttd + 2));
    $sheet->setCellValue("G" . ($ttd + 2), "Nama");
    $sheet->setCellValue("I" . ($ttd + 2), "Alamat");
    $sheet->setCellValue("K" . ($ttd + 2), "Tanda Tangan");

    for ($i = 1; $i <= 5; $i++) {
        $approvalRow = $ttd + 2 + $i;
        $sheet->mergeCells("G$approvalRow:H$approvalRow");
        $sheet->mergeCells("I$approvalRow:J$approvalRow");
        $sheet->setCellValue("G$approvalRow", "$i. ................................");
        $sheet->setCellValue("I$approvalRow", "................................................");
        $sheet->setCellValue("K$approvalRow", "........................");
        $sheet->getRowDimension($approvalRow)->setRowHeight(22);
    }

    foreach ([$ttd + 6, $ttd + 7, $ttd + 11] as $signatureRow) $sheet->mergeCells("B$signatureRow:F$signatureRow");
    $sheet->setCellValue("B" . ($ttd + 6), "Mengetahui");
    $sheet->setCellValue("B" . ($ttd + 7), "Ketua RW " . sprintf("%02d", $rw));
    $sheet->getStyle('B' . ($ttd + 7))->getFont()->setBold(true);
    $sheet->setCellValue("B" . ($ttd + 11), "(................................)");
    $sheet->getStyle('B' . ($ttd + 6) . ':F' . ($ttd + 11))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    /* LEBAR KOLOM DAN PENGATURAN CETAK */
    $sheet->getColumnDimension('A')->setWidth(10);
    $sheet->getColumnDimension('B')->setWidth(25);
    $sheet->getColumnDimension('C')->setWidth(30);
    $sheet->getColumnDimension('D')->setWidth(8);
    $sheet->getColumnDimension('E')->setWidth(10);
    $sheet->getColumnDimension('F')->setWidth(16);
    $sheet->getColumnDimension('G')->setWidth(16);
    $sheet->getColumnDimension('H')->setWidth(18);
    $sheet->getColumnDimension('I')->setWidth(30);
    $sheet->getColumnDimension('J')->setWidth(25);
    $sheet->getColumnDimension('K')->setWidth(20);
    $sheet->freezePane('D11');
    $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
        ->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToPage(true)->setFitToWidth(1)->setFitToHeight(0)
        ->setRowsToRepeatAtTopByStartAndEnd(9, 10)->setPrintArea('A1:K' . ($ttd + 11));
    $sheet->getPageMargins()->setTop(0.3)->setBottom(0.3)->setLeft(0.25)->setRight(0.25);
}

/* ======================================================
   QUERY DATA RT BERKELAS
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
   QUERY DATA MUSRENBANG DI RT YANG SAMA
====================================================== */
$sqlM = "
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
WHERE uw.jenis_usulan = 'musrenbang'
AND uw.is_deleted = 0
AND uw.rw = ?
AND uw.no_rt = ?
ORDER BY uw.id ASC
";

$stmtM = $conn->prepare($sqlM);
$stmtM->bind_param("ii", $rw, $rt);
$stmtM->execute();
$resM = $stmtM->get_result();
$nihilM = ($resM->num_rows === 0);

$dataM = [];
while ($r = $resM->fetch_assoc()) {
    if (!isset($dataM[$r['id']])) {
        $dataM[$r['id']] = $r;
        $dataM[$r['id']]['gambar'] = [];
    }
    if (!empty($r['nama_file'])) {
        $dataM[$r['id']]['gambar'][] = $r['nama_file'];
    }
}
$stmtM->close();

/* ======================================================
   SPREADSHEET
====================================================== */
$spreadsheet = new Spreadsheet();
$spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

/* SHEET 1: FORM 1.3 — REKAPITULASI USULAN RT BERKELAS */
buildForm13Sheet($spreadsheet->getActiveSheet(), $data, $nihil, $rt, $rw, 'rt');

/* SHEET 2: FORM 1.3 — REKAPITULASI USULAN MUSRENBANG DI RT TERSEBUT */
$sheetM = $spreadsheet->createSheet();
buildForm13Sheet($sheetM, $dataM, $nihilM, $rt, $rw, 'musrenbang');
$spreadsheet->setActiveSheetIndex(0);

/* ======================================================
   SIMPAN FILE DAN KIRIM LANGSUNG KE BROWSER
====================================================== */
$conn->close();
if (ob_get_length()) ob_end_clean();

$filename = 'RT_Berkelas_RW' . $rw . '_RT' . $rt . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.xlsx';
$dir = '/home/pertapa/simpan/';
$writer = new Xlsx($spreadsheet);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

if (is_dir($dir) && is_writable($dir)) {
    $path = $dir . $filename;
    $writer->save($path);
    chmod($path, 0640);
    header('Content-Length: ' . filesize($path));
    readfile($path);
} else {
    $writer->save('php://output');
}
