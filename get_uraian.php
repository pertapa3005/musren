<?php
include "koneksi.php";

$perangkat = $_GET['perangkat_daerah'] ?? '';
$tipe = ($_GET['jenis_usulan'] ?? '') === 'rt' ? 'RTB' : 'Musrenbang';

$stmt = $conn->prepare("
    SELECT id, uraian
    FROM usulan_musrenbang
    WHERE perangkat_daerah = ? AND tipe = ?
    ORDER BY id ASC
");
$stmt->bind_param("ss", $perangkat, $tipe);
$stmt->execute();

$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
