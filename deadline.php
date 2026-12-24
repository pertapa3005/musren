<?php
// Kompatibel dengan database lama yang belum menjalankan migrasi settings.
function ensureProposalSettings(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS simpan_settings (
        setting_key VARCHAR(64) PRIMARY KEY,
        setting_value VARCHAR(255) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Semua batas waktu usulan menggunakan WIB, termasuk pada server berzona UTC.
function proposalDeadline(mysqli $conn): ?DateTimeImmutable
{
    ensureProposalSettings($conn);
    $result = $conn->query("SELECT setting_value FROM simpan_settings WHERE setting_key='proposal_deadline'");
    $row = $result->fetch_assoc();
    if (!$row || $row['setting_value'] === '') return null;
    return new DateTimeImmutable($row['setting_value'], new DateTimeZone('Asia/Jakarta'));
}

function proposalsClosed(?DateTimeImmutable $deadline): bool
{
    return $deadline !== null && new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')) > $deadline;
}
