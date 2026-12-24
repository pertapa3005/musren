<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../koneksi.php';
$master = $conn->query("SELECT id, perangkat_daerah FROM usulan_musrenbang WHERE tipe='Musrenbang' AND harga > 0 ORDER BY id LIMIT 1")->fetch_assoc();
foreach (['simpan_usulan.php' => '', 'kelurahan/crud.php' => 'create', 'kelurahan/crud.php?update' => 'update'] as $target => $action) {
    $post = ['action'=>$action, 'id'=>0, 'jenis_usulan'=>'rt', 'rw'=>9999, 'no_rt'=>1, 'perangkat_daerah'=>$master['perangkat_daerah'], 'usulan_id'=>$master['id'], 'volume'=>1, 'permasalahan'=>'FILTER_REGRESSION_TEST'];
    $file = explode('?', $target)[0];
    $code = 'chdir(' . var_export(dirname(__DIR__), true) . '); require "koneksi.php"; $ddl=$conn->query("SHOW CREATE TABLE usulan_warga")->fetch_row()[1]; $conn->query(str_replace("CREATE TABLE", "CREATE TEMPORARY TABLE", $ddl)); $conn->query("CREATE TEMPORARY TABLE simpan_settings (setting_key VARCHAR(64) PRIMARY KEY, setting_value VARCHAR(255))");';
    // UPDATE memakai ID yang ada tanpa mengubahnya: query wajib ditolak sebelum UPDATE.
    if ($action === 'update') {
        $post['id'] = (int)$conn->query('SELECT COALESCE(MAX(id), 1) FROM usulan_warga')->fetch_row()[0];
    }
    $code .= 'session_start(); $_SESSION=["login"=>true,"role"=>"kelurahan","rw"=>9999]; session_write_close(); $_POST=' . var_export($post, true) . ';';
    $code .= 'chdir(' . var_export(dirname(dirname(__DIR__) . '/' . $file), true) . '); require ' . var_export(basename($file), true) . ';';
    $p = proc_open([PHP_BINARY, '-r', $code], [1=>['pipe','w'], 2=>['pipe','w']], $pipes);
    $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
    if ($err !== '' || strpos($out, 'Usulan tidak sesuai jenis atau perangkat daerah') === false) {
        throw new RuntimeException("$target belum menolak tipe master yang berbeda. " . $err);
    }
    echo "PASS: $target menolak master Musrenbang untuk RTB", PHP_EOL;
}
