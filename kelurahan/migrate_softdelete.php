<?php
/**
 * MIGRATION: Tambah kolom is_deleted pada tabel usulan_warga
 * Jalankan sekali saja dari browser: http://127.0.0.1/musren/kelurahan/migrate_softdelete.php
 * Setelah berhasil, hapus file ini.
 */
require_once '../koneksi.php';

$sql = "ALTER TABLE usulan_warga ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER alamat";

if ($conn->query($sql) === TRUE) {
    echo "<h2>✅ Migrasi berhasil!</h2>";
    echo "<p>Kolom <code>is_deleted</code> berhasil ditambahkan ke tabel <code>usulan_warga</code>.</p>";
    echo "<p><strong>Silakan hapus file ini (migrate_softdelete.php) sekarang.</strong></p>";
    echo "<p><a href='index.php'>← Kembali ke Dashboard</a></p>";
} else {
    // Kemungkinan kolom sudah ada
    if ($conn->errno === 1060) {
        echo "<h2>ℹ️ Kolom sudah ada</h2>";
        echo "<p>Kolom <code>is_deleted</code> sudah ada di tabel <code>usulan_warga</code>. Tidak perlu migrasi.</p>";
        echo "<p><strong>Silakan hapus file ini (migrate_softdelete.php) sekarang.</strong></p>";
        echo "<p><a href='index.php'>← Kembali ke Dashboard</a></p>";
    } else {
        echo "<h2>❌ Migrasi gagal</h2>";
        echo "<pre>" . $conn->error . "</pre>";
    }
}

$conn->close();
