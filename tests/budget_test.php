<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../koneksi.php';
if (($argv[1] ?? '') === '--case') {
    $c = json_decode($argv[2], true);
    foreach (['usulan_warga', 'usulan_musrenbang'] as $table) {
        $ddl = $conn->query("SHOW CREATE TABLE `$table`")->fetch_row()[1];
        $conn->query(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $ddl));
    }
    $conn->query("CREATE TEMPORARY TABLE simpan_settings (setting_key VARCHAR(64) PRIMARY KEY, setting_value VARCHAR(255))");
    $stmt = $conn->prepare('INSERT INTO usulan_musrenbang (id,uraian,harga,tipe,perangkat_daerah) VALUES (1,\'Budget test\',1000000,?,?)');
    $tipe = $c['jenis'] === 'rt' ? 'RTB' : 'Musrenbang';
    $stmt->bind_param('ss', $tipe, $c['pd']); $stmt->execute();
    foreach ($c['existing'] as $r) {
        $stmt = $conn->prepare('INSERT INTO usulan_warga (id,jenis_usulan,rw,no_rt,usulan_id,perangkat_daerah,permasalahan,volume,subtotal,is_deleted) VALUES (?,?,?,?,1,?,\'Existing\',1,?,?)');
        $stmt->bind_param('isiisii', $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6]); $stmt->execute();
    }
    session_start(); $_SESSION = ['login'=>true,'rw'=>1,'role'=>'kelurahan']; session_write_close();
    $_POST = ['action'=>$c['mode'], 'id'=>10, 'jenis_usulan'=>$c['jenis'], 'rw'=>1, 'no_rt'=>1, 'perangkat_daerah'=>$c['pd'], 'usulan_id'=>1, 'volume'=>$c['volume'], 'permasalahan'=>'Budget test'];
    if ($c['mode'] === 'rw') { require __DIR__ . '/../simpan_usulan.php'; }
    else { chdir(__DIR__ . '/../kelurahan'); require 'crud.php'; }
    exit;
}
$cases = [
    ['Kecamatan melebihi 63 juta','musrenbang','Kecamatan',64,[],false],
    ['Kecamatan tepat 63 juta','musrenbang','Kecamatan',63,[],true],
    ['OPD lain boleh 100 juta','musrenbang','Dinas Pekerjaan Umum',100,[],true],
    ['Kelurahan tidak dibatasi Kecamatan','musrenbang','Kelurahan',100,[],true],
    ['Akumulasi Kecamatan ditolak','musrenbang','Kecamatan',24,[[1,'musrenbang',1,0,'Kecamatan',40000000,0]],false],
    ['Akumulasi tepat batas','musrenbang','Kecamatan',23,[[1,'musrenbang',1,0,'Kecamatan',40000000,0]],true],
    ['Kecamatan abaikan OPD lain dan data dihapus','musrenbang','Kecamatan',60,[[1,'musrenbang',1,0,'Kelurahan',100000000,0],[2,'musrenbang',1,0,'Kecamatan',50000000,1],[3,'musrenbang',2,0,'Kecamatan',60000000,0]],true],
    ['RT melebihi 50 juta','rt','Dinas Lingkungan Hidup',51,[],false],
    ['RT tepat 50 juta','rt','Dinas Lingkungan Hidup',50,[],true],
    ['RT gabungan semua OPD','rt','Dinas Lingkungan Hidup',21,[[1,'rt',1,1,'Kelurahan',30000000,0]],false],
    ['RT lain RW lain dan dihapus tidak dihitung','rt','Kelurahan',50,[[1,'rt',1,2,'Kelurahan',50000000,0],[2,'rt',2,1,'Kelurahan',50000000,0],[3,'rt',1,1,'Kelurahan',50000000,1]],true],
];
$count=0;
foreach (['rw','create','update'] as $mode) {
    foreach ($cases as [$name,$jenis,$pd,$volume,$existing,$allowed]) {
        if ($mode === 'update') $existing[] = [10,$jenis,1,1,$pd,10000000,0];
        $payload = compact('mode','jenis','pd','volume','existing');
        $p = proc_open([PHP_BINARY,__FILE__,'--case',json_encode($payload)], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); $status=proc_close($p);
        if ($status !== 0 || $err !== '') throw new RuntimeException($err);
        $success = $mode === 'rw' ? strpos($out,'Usulan Berhasil Disimpan') !== false : (json_decode($out,true)['ok'] ?? false);
        if ($success !== $allowed || (!$allowed && strpos($out,'melebihi batas Rp') === false)) throw new RuntimeException("FAIL $mode: $name; response: " . substr($out,0,300));
        echo "PASS $mode: $name", PHP_EOL; $count++;
    }
}
echo "Passed $count budget scenarios",PHP_EOL;
