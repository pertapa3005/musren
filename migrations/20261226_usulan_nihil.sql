CREATE TABLE IF NOT EXISTS usulan_nihil (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jenis_usulan VARCHAR(20) NOT NULL,
    rw TINYINT NOT NULL,
    no_rt TINYINT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_usulan_nihil (jenis_usulan, rw, no_rt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
