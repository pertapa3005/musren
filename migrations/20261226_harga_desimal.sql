-- Harga satuan dan subtotal usulan memakai desimal
ALTER TABLE usulan_musrenbang MODIFY harga DECIMAL(18,2) NULL DEFAULT NULL;
ALTER TABLE usulan_warga MODIFY subtotal DECIMAL(18,2) NOT NULL DEFAULT 0.00;

-- Perbaiki harga satuan Rehabilitasi Jalan Usaha Tani (Rabat Beton): 6.276.625,42
UPDATE usulan_musrenbang
SET harga = 6276625.42
WHERE id = 115 AND uraian = 'Rehabilitasi Jalan Usaha Tani (Rabat Beton)';
