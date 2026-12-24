<?php
include "koneksi.php";
$tipe = ($_GET['jenis_usulan'] ?? '') === 'rt' ? 'RTB' : 'Musrenbang';

$sql = "SELECT DISTINCT perangkat_daerah 
        FROM usulan_musrenbang
        WHERE perangkat_daerah IS NOT NULL
        AND perangkat_daerah != ''
        AND tipe = ?
        ORDER BY perangkat_daerah ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $tipe);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row["perangkat_daerah"];
}

echo json_encode($data);
