<?php
include "koneksi.php";

$id = intval($_GET['id'] ?? 0);
$tipe = ($_GET['jenis_usulan'] ?? '') === 'rt' ? 'RTB' : 'Musrenbang';

$stmt = $conn->prepare("
    SELECT definisi, satuan, harga
    FROM usulan_musrenbang
    WHERE id = ? AND tipe = ?
");
$stmt->bind_param("is", $id, $tipe);
$stmt->execute();

$result = $stmt->get_result();
echo json_encode($result->fetch_assoc());
