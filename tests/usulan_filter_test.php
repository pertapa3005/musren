<?php
// Jalankan dengan PHP CLI. Hanya membaca database aplikasi.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../koneksi.php';

function checkFilter(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
    echo "PASS: $message", PHP_EOL;
}

function endpoint(string $file, array $params)
{
    $code = 'chdir(' . var_export(dirname(__DIR__), true) . '); $_GET=' . var_export($params, true) . '; require ' . var_export($file, true) . ';';
    $process = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    if (proc_close($process) !== 0 || $error !== '') throw new RuntimeException($error);
    return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
}

$rows = $conn->query('SELECT id, uraian, perangkat_daerah, tipe, definisi, satuan, harga FROM usulan_musrenbang ORDER BY id')->fetch_all(MYSQLI_ASSOC);
checkFilter(count($rows) > 0, 'Data master tersedia');
foreach (['rt' => 'RTB', 'musrenbang' => 'Musrenbang', '' => 'Musrenbang'] as $jenis => $tipe) {
    $expected = array_values(array_filter($rows, fn($r) => $r['tipe'] === $tipe));
    checkFilter(count($expected) > 0, "Master $tipe tersedia");
    $opds = array_values(array_unique(array_column($expected, 'perangkat_daerah')));
    foreach ($opds as $opd) {
        $actual = endpoint('get_uraian.php', ['jenis_usulan' => $jenis, 'perangkat_daerah' => $opd]);
        $ids = array_column($actual, 'id');
        $expectedIds = array_column(array_filter($expected, fn($r) => $r['perangkat_daerah'] === $opd), 'id');
        checkFilter(array_map('intval', $ids) === array_map('intval', $expectedIds), "Uraian jenis '$jenis' / $opd hanya $tipe");
    }
    $actualOpds = endpoint('get_perangkat.php', ['jenis_usulan' => $jenis]);
    $opds = array_values(array_filter($opds, fn($p) => $p !== null && $p !== ''));
    sort($opds); sort($actualOpds);
    checkFilter($actualOpds === $opds, "Perangkat jenis '$jenis' sesuai master $tipe");
    $match = $expected[0];
    $detail = endpoint('get_detail.php', ['jenis_usulan' => $jenis, 'id' => $match['id']]);
    checkFilter((string)$detail['harga'] === (string)$match['harga'], "Detail $tipe sesuai master");
    $other = array_values(array_filter($rows, fn($r) => $r['tipe'] !== $tipe))[0];
    checkFilter(endpoint('get_detail.php', ['jenis_usulan' => $jenis, 'id' => $other['id']]) === null, "Detail tipe berbeda ditolak untuk '$jenis'");
}
