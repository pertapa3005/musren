<?php
// Dipakai oleh form RW dan CRUD kelurahan agar aturan anggaran sama.
function proposalBudgetError(mysqli $conn, string $jenis, int $rw, int $rt, string $perangkat, float $subtotal, int $excludeId = 0): ?string
{
    if ($jenis === 'rt') {
        $limit = 50000000;
        $scope = "jenis_usulan = 'rt' AND rw = ? AND no_rt = ?";
        $label = "RT Berkelas (RW $rw RT $rt, semua perangkat daerah)";
        $lock = "simpan:budget:rt:$rw:$rt";
    } elseif ($jenis === 'musrenbang' && strtolower(trim($perangkat)) === 'kecamatan') {
        $limit = 63000000;
        $scope = "jenis_usulan = 'musrenbang' AND rw = ? AND LOWER(TRIM(perangkat_daerah)) = 'kecamatan'";
        $label = "Musrenbang Kecamatan (RW $rw)";
        $lock = "simpan:budget:musrenbang:$rw";
    } else {
        return null;
    }

    // Kunci tetap dipegang sampai koneksi ditutup (setelah INSERT/UPDATE),
    // sehingga dua permintaan bersamaan tidak menggunakan sisa pagu yang sama.
    $stmt = $conn->prepare('SELECT GET_LOCK(?, 10)');
    $stmt->bind_param('s', $lock);
    $stmt->execute();
    $locked = $stmt->get_result()->fetch_row()[0];
    $stmt->close();
    if ((int) $locked !== 1) return 'Anggaran sedang diproses. Silakan coba lagi.';

    $stmt = $conn->prepare("SELECT COALESCE(SUM(subtotal), 0) FROM usulan_warga WHERE $scope AND is_deleted = 0 AND id <> ?");
    if ($jenis === 'rt') $stmt->bind_param('iii', $rw, $rt, $excludeId);
    else $stmt->bind_param('ii', $rw, $excludeId);
    $stmt->execute();
    $total = (float) $stmt->get_result()->fetch_row()[0];
    $stmt->close();
    if ($total + $subtotal > $limit) {
        return "Total usulan $label melebihi batas Rp " . number_format($limit, 0, ',', '.');
    }
    return null;
}
