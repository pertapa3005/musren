-- Samakan collation tabel usulan_nihil dengan tabel usulan lain
ALTER TABLE usulan_nihil CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
