<?php
session_start();
ob_start();

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/koneksi.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/* ===============================
   VALIDASI SESSION
================================ */
if (($_SESSION['login'] ?? false) !== true || !isset($_SESSION['rw'])) die('Akses ditolak');
$rw = (int) $_SESSION['rw'];

/* ===============================
   HELPER
================================ */
function setKolom($sheet) {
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
}

function borderAll($sheet, $range) {
    $sheet->getStyle($range)->applyFromArray([
        'alignment' => [
            'vertical' => Alignment::VERTICAL_CENTER,
            'wrapText' => true
        ],
        'borders' => [
            'allBorders' => ['borderStyle' => Border::BORDER_THIN]
        ]
    ]);
}

function buildForm23Sheet($sheet, array $data, bool $nihil, int $rw, string $jenis, array $nihilRts = []): void
{
    $isRtb = ($jenis === 'rt');

    $sheet->setTitle($isRtb ? 'Form 2.3 RT Berkelas' : 'Form 2.3');
    $sheet->setShowGridlines(false);

    /* ===== JUDUL DAN IDENTITAS ===== */
    $sheet->mergeCells('A1:K1');
    $sheet->setCellValue('A1', 'Form 2.3 (Lampiran Berita Acara Rembug RW)');
    $sheet->getStyle('A1')->getFont()->setBold(true);
    $sheet->getRowDimension(1)->setRowHeight(22);
    $sheet->mergeCells('A2:K2');
    $sheet->setCellValue('A2', "REKAPITULASI DAFTAR USULAN\n" . ($isRtb ? 'RT BERKELAS' : 'MUSRENBANG'));
    $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
    $sheet->getRowDimension(2)->setRowHeight(38);
    foreach ([3,4,5,6] as $identityRow) $sheet->mergeCells("A$identityRow:E$identityRow");
    $sheet->setCellValue('A3', 'RW : ' . sprintf('%02d', $rw));
    $sheet->setCellValue('A4', 'Kelurahan : Pandanwangi');
    $sheet->setCellValue('A5', 'Kecamatan : Blimbing');
    $sheet->setCellValue('A6', 'Kota : Kota Malang');

    /* ===== TABEL REKAP 11 KOLOM ===== */
    $sheet->fromArray([
        "No.\n(Prioritas)", 'Permasalahan', 'Uraian Usulan', 'Volume', 'Satuan',
        'Harga per Satuan', 'Subtotal Biaya', 'Kelompok Sasaran',
        'Alamat Lengkap/Lokasi', 'Perangkat Daerah Pengampu', 'Keterangan'
    ], null, 'A9');
    $sheet->fromArray(['(1)','(2)','(3)','(4)','(5)','(6)','(7)','(8)','(9)','(10)','(11)'], null, 'A10');
    setKolom($sheet);
    $sheet->getStyle('A9:K10')->getFont()->setBold(true);
    $sheet->getStyle('A9:K10')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getRowDimension(9)->setRowHeight(48);
    $sheet->getRowDimension(10)->setRowHeight(18);
    $row = 11;
    $no = 1;

    foreach ($data as $r) {
        $problem = preg_replace('/^(?:#(?:RT\d+)?RW\d+_)?P\d+\s+/i', '', trim($r['permasalahan']));
        $uraian = trim((string) $r['uraian']);
        if ($isRtb) {
            $uraian = '#RTB_' . preg_replace('/^#RTB_/i', '', $uraian);
            $problem .= '(RT ' . sprintf('%02d', (int) $r['no_rt']) . ')';
        }

        $sheet->setCellValue("A$row", $no);
        // Teks input tidak boleh ditafsirkan sebagai formula Excel.
        foreach (['B'=>"P$no " . $problem, 'C'=>$uraian, 'E'=>$r['satuan'],
                  'H'=>$r['kelompok_sasaran'], 'I'=>$r['alamat'], 'J'=>$r['perangkat_daerah']] as $column=>$value) {
            $sheet->setCellValueExplicit("$column$row", (string) $value, DataType::TYPE_STRING);
        }
        $sheet->setCellValue("D$row", (float) $r['volume']);
        $sheet->setCellValue("F$row", (float) $r['harga']);
        $sheet->setCellValue("G$row", "=D$row*F$row");

        $sheet->getStyle("F{$row}:G{$row}")
              ->getNumberFormat()->setFormatCode('#,##0');

        $lines = 1;
        foreach (['B'=>22, 'C'=>26, 'H'=>18, 'I'=>24, 'J'=>23] as $column=>$chars) {
            $wrapped = 0;
            foreach (explode("\n", (string) $sheet->getCell("$column$row")->getValue()) as $line) {
                $wrapped += max(1, (int) ceil(mb_strlen($line) / $chars));
            }
            $lines = max($lines, $wrapped);
        }
        $imageOffset = 4;
        foreach (array_unique($r['gambar']) as $filename) {
            $path = __DIR__ . '/uploads/' . basename($filename);
            if (is_file($path) && @getimagesize($path) !== false) {
                $img = new Drawing();
                $img->setPath($path);
                $img->setWidthAndHeight(115, 75);
                $img->setCoordinates("K{$row}");
                $img->setOffsetX(4)->setOffsetY($imageOffset);
                $img->setWorksheet($sheet);
                $imageOffset += $img->getHeight() + 6;
            }
        }

        $sheet->getRowDimension($row)->setRowHeight(max(54, $lines * 15 + 8, $imageOffset * 0.75 + 4));
        $row++;
        $no++;
    }
    if ($nihilRts) {
        foreach ($nihilRts as $nrt) {
            $sheet->setCellValue("A$row", $no);
            $sheet->mergeCells("B$row:K$row");
            $sheet->setCellValueExplicit("B$row", 'NIHIL — RT ' . sprintf('%02d', $nrt) . ' tidak ada usulan', DataType::TYPE_STRING);
            $sheet->getStyle("A$row:K$row")->getFont()->setBold(true);
            $sheet->getStyle("B$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($row)->setRowHeight(30);
            $row++;
            $no++;
        }
    } elseif ($nihil) {
        $sheet->setCellValue("A$row", 1);
        $sheet->mergeCells("B$row:K$row");
        $sheet->setCellValue("B$row", 'NIHIL — Tidak ada usulan');
        $sheet->getStyle("A$row:K$row")->getFont()->setBold(true);
        $sheet->getStyle("B$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension($row)->setRowHeight(30);
        $row++;
    }

    $sheet->mergeCells("A$row:F$row");
    $sheet->setCellValue("A$row", 'Total Biaya');
    $sheet->setCellValue("G$row", '=SUM(G11:G' . ($row - 1) . ')');
    $sheet->getStyle("A$row:G$row")->getFont()->setBold(true);
    $sheet->getStyle("A$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $sheet->getStyle("G$row")->getNumberFormat()->setFormatCode('#,##0');
    $sheet->getRowDimension($row)->setRowHeight(22);
    borderAll($sheet, "A9:K$row");
    $sheet->getStyle('A11:K' . ($row - 1))->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

    /* ===== PENGESAHAN RW, LURAH, DAN LIMA WARGA ===== */
    $ttd = $row + 3;
    $sheet->setCellValue("B$ttd", 'Ketua RW ' . sprintf('%02d', $rw));
    $sheet->mergeCells("D$ttd:F$ttd");
    $sheet->setCellValue("D$ttd", 'Sekretaris RW ' . sprintf('%02d', $rw));
    $sheet->getStyle("B$ttd:F$ttd")->getFont()->setBold(true);
    $sheet->setCellValue('B' . ($ttd + 4), '(....................)');
    $sheet->mergeCells('D' . ($ttd + 4) . ':F' . ($ttd + 4));
    $sheet->setCellValue('D' . ($ttd + 4), '(....................)');
    $sheet->mergeCells("G$ttd:K$ttd");
    $sheet->setCellValue("G$ttd", 'Malang, ................................');
    $sheet->mergeCells('G' . ($ttd + 1) . ':K' . ($ttd + 1));
    $sheet->setCellValue('G' . ($ttd + 1), 'Mengetahui dan menyetujui:');
    for ($i = 0; $i <= 5; $i++) {
        $approvalRow = $ttd + 2 + $i;
        $sheet->mergeCells("G$approvalRow:H$approvalRow");
        $sheet->mergeCells("I$approvalRow:J$approvalRow");
        $sheet->setCellValue("G$approvalRow", $i === 0 ? 'Nama' : "$i. ................................");
        $sheet->setCellValue("I$approvalRow", $i === 0 ? 'Alamat' : '................................................');
        $sheet->setCellValue("K$approvalRow", $i === 0 ? 'Tanda Tangan' : '........................');
        $sheet->getRowDimension($approvalRow)->setRowHeight(22);
    }
    foreach ([$ttd + 6, $ttd + 7, $ttd + 11] as $signatureRow) $sheet->mergeCells("B$signatureRow:F$signatureRow");
    $sheet->setCellValue('B' . ($ttd + 6), 'Mengetahui');
    $sheet->setCellValue('B' . ($ttd + 7), 'Lurah Pandanwangi');
    $sheet->getStyle('B' . ($ttd + 7))->getFont()->setBold(true);
    $sheet->setCellValue('B' . ($ttd + 11), '(................................)');
    $sheet->getStyle('B' . ($ttd + 6) . ':F' . ($ttd + 11))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    /* ===== CETAK ===== */
    $sheet->freezePane('D11');
    $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
        ->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToPage(true)->setFitToWidth(1)->setFitToHeight(0)
        ->setRowsToRepeatAtTopByStartAndEnd(9, 10)->setPrintArea('A1:K' . ($ttd + 11));
    $sheet->getPageMargins()->setTop(0.3)->setBottom(0.3)->setLeft(0.25)->setRight(0.25);
}

/* ===============================
   AMBIL DATA MUSRENBANG RW
================================ */
$sql = "
SELECT u.*, g.nama_file, m.uraian, m.satuan, m.harga
FROM usulan_warga u
LEFT JOIN usulan_warga_gambar g ON g.usulan_warga_id = u.id
LEFT JOIN usulan_musrenbang m ON m.id = u.usulan_id
WHERE u.jenis_usulan='musrenbang' AND u.is_deleted = 0 AND u.rw=?
ORDER BY u.no_rt ASC, u.id ASC, g.id ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $rw);
$stmt->execute();
$res = $stmt->get_result();

$nihil = ($res->num_rows == 0);

/* ===============================
   SATU BARIS PER USULAN, MESKIPUN MEMILIKI BEBERAPA FOTO
================================ */
$data = [];
while ($r = $res->fetch_assoc()) {
    if (!isset($data[$r['id']])) {
        $data[$r['id']] = $r;
        $data[$r['id']]['gambar'] = [];
    }
    if (!empty($r['nama_file'])) $data[$r['id']]['gambar'][] = $r['nama_file'];
}
$stmt->close();

/* ===============================
   AMBIL DATA RT BERKELAS DI RW YANG SAMA
================================ */
$sqlRtb = "
SELECT u.*, g.nama_file, m.uraian, m.satuan, m.harga
FROM usulan_warga u
LEFT JOIN usulan_warga_gambar g ON g.usulan_warga_id = u.id
LEFT JOIN usulan_musrenbang m ON m.id = u.usulan_id
WHERE u.jenis_usulan='rt' AND u.is_deleted = 0 AND u.rw=?
ORDER BY u.no_rt ASC, u.id ASC, g.id ASC
";
$stmtRtb = $conn->prepare($sqlRtb);
$stmtRtb->bind_param('i', $rw);
$stmtRtb->execute();
$resRtb = $stmtRtb->get_result();

$nihilRtb = ($resRtb->num_rows == 0);

$dataRtb = [];
while ($r = $resRtb->fetch_assoc()) {
    if (!isset($dataRtb[$r['id']])) {
        $dataRtb[$r['id']] = $r;
        $dataRtb[$r['id']]['gambar'] = [];
    }
    if (!empty($r['nama_file'])) $dataRtb[$r['id']]['gambar'][] = $r['nama_file'];
}
$stmtRtb->close();

/* ===============================
   RT NIHIL PADA RT BERKELAS DI RW YANG SAMA
================================ */
$nihilRts = [];
$sqlNihil = "
SELECT DISTINCT n.no_rt
FROM usulan_nihil n
WHERE n.jenis_usulan='rt' AND n.rw=? AND n.no_rt BETWEEN 1 AND 21
  AND NOT EXISTS (
      SELECT 1 FROM usulan_warga uw
      WHERE uw.rw=n.rw AND uw.no_rt=n.no_rt
        AND uw.jenis_usulan=n.jenis_usulan AND uw.is_deleted=0
  )
ORDER BY n.no_rt
";
$stmtNihil = $conn->prepare($sqlNihil);
$stmtNihil->bind_param('i', $rw);
$stmtNihil->execute();
$resNihil = $stmtNihil->get_result();
while ($r = $resNihil->fetch_assoc()) {
    $nihilRts[] = (int) $r['no_rt'];
}
$stmtNihil->close();

/* ===============================
   SPREADSHEET
================================ */
$spreadsheet = new Spreadsheet();
$spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

/* SHEET 1: FORM 2.3 — REKAP USULAN MUSRENBANG RW */
buildForm23Sheet($spreadsheet->getActiveSheet(), $data, $nihil, $rw, 'musrenbang');

/* SHEET 2: FORM 2.3 — REKAP USULAN RT BERKELAS DI RW TERSEBUT */
$sheetRtb = $spreadsheet->createSheet();
buildForm23Sheet($sheetRtb, $dataRtb, $nihilRtb, $rw, 'rt', $nihilRts);
$spreadsheet->setActiveSheetIndex(0);

/* ===============================
   OUTPUT
================================ */
if (ob_get_length()) ob_end_clean();

$filename = 'Form_2.3_Musrenbang_RW_' . $rw . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.xlsx';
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
exit;
