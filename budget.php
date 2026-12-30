<?php
// Dipakai oleh form RW dan CRUD kelurahan agar aturan anggaran sama.
function proposalBudgetRule(string $jenis, int $rw, int $rt, string $perangkat): ?array
{
    if ($jenis === 'rt') {
        return [
            'limit'  => 50000000,
            'scope'  => "jenis_usulan = 'rt' AND rw = ? AND no_rt = ?",
            'types'  => 'ii',
            'params' => [$rw, $rt],
            'label'  => "RT Berkelas (RW $rw RT $rt, semua perangkat daerah)",
            'lock'   => "simpan:budget:rt:$rw:$rt",
        ];
    }
    if ($jenis === 'musrenbang' && strtolower(trim($perangkat)) === 'kecamatan') {
        return [
            'limit'  => 63000000,
            'scope'  => "jenis_usulan = 'musrenbang' AND rw = ? AND LOWER(TRIM(perangkat_daerah)) = 'kecamatan'",
            'types'  => 'i',
            'params' => [$rw],
            'label'  => "Musrenbang Kecamatan (RW $rw)",
            'lock'   => "simpan:budget:musrenbang:$rw",
        ];
    }
    return null;
}

function proposalBudgetUsed(mysqli $conn, array $rule, int $excludeId = 0): float
{
    $stmt = $conn->prepare("SELECT COALESCE(SUM(subtotal), 0) FROM usulan_warga WHERE {$rule['scope']} AND is_deleted = 0 AND id <> ?");
    $stmt->bind_param($rule['types'] . 'i', ...array_merge($rule['params'], [$excludeId]));
    $stmt->execute();
    $total = (float) $stmt->get_result()->fetch_row()[0];
    $stmt->close();
    return $total;
}

// Sisa anggaran untuk ditampilkan di form (hanya baca, tanpa lock).
function proposalBudgetRemaining(mysqli $conn, string $jenis, int $rw, int $rt, string $perangkat, int $excludeId = 0): ?array
{
    $rule = proposalBudgetRule($jenis, $rw, $rt, $perangkat);
    if ($rule === null) return null;
    $used = proposalBudgetUsed($conn, $rule, $excludeId);
    return [
        'limit'   => $rule['limit'],
        'terpakai' => $used,
        'sisa'    => max(0, $rule['limit'] - $used),
    ];
}

function proposalBudgetError(mysqli $conn, string $jenis, int $rw, int $rt, string $perangkat, float $subtotal, int $excludeId = 0): ?string
{
    $rule = proposalBudgetRule($jenis, $rw, $rt, $perangkat);
    if ($rule === null) {
        return null;
    }
    $limit = $rule['limit'];
    $label = $rule['label'];
    $lock  = $rule['lock'];

    // Kunci tetap dipegang sampai koneksi ditutup (setelah INSERT/UPDATE),
    // sehingga dua permintaan bersamaan tidak menggunakan sisa pagu yang sama.
    $stmt = $conn->prepare('SELECT GET_LOCK(?, 10)');
    $stmt->bind_param('s', $lock);
    $stmt->execute();
    $locked = $stmt->get_result()->fetch_row()[0];
    $stmt->close();
    if ((int) $locked !== 1) return 'Anggaran sedang diproses. Silakan coba lagi.';

    $total = proposalBudgetUsed($conn, $rule, $excludeId);
    if ($total + $subtotal > $limit) {
        return "Total usulan $label melebihi batas Rp " . number_format($limit, 0, ',', '.');
    }
    return null;
}
