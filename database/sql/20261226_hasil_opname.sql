-- Jalankan pada database aplikasi yang aktif. Seluruh tabel baru memakai InnoDB.
CREATE TABLE IF NOT EXISTS stockopname_hasil_batch (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 jenis VARCHAR(10) NOT NULL,
 awal_id BIGINT UNSIGNED NULL,
 nama VARCHAR(150) NOT NULL,
 filename VARCHAR(255) NULL,
 created_by VARCHAR(100) NOT NULL,
 created_at DATETIME NOT NULL,
 jumlah_input INT UNSIGNED NOT NULL DEFAULT 0,
 jumlah_master INT UNSIGNED NOT NULL DEFAULT 0,
 jumlah_pending INT UNSIGNED NOT NULL DEFAULT 0,
 summary_json LONGTEXT NULL,
 PRIMARY KEY (id), KEY idx_awal (awal_id, jenis),
 CONSTRAINT fk_hasil_batch_awal FOREIGN KEY (awal_id) REFERENCES stockopname_hasil_batch(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS hasill_opname_awal (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 batch_id BIGINT UNSIGNED NOT NULL,
 jenis VARCHAR(10) NOT NULL,
 kode_barang VARCHAR(255) NULL,
 nama_barang TEXT NULL,
 expired_date VARCHAR(30) NULL,
 qty BIGINT NOT NULL DEFAULT 0,
 qty_pcs BIGINT NOT NULL DEFAULT 0,
 qty_box BIGINT NOT NULL DEFAULT 0,
 input_by VARCHAR(255) NULL,
 wilayah VARCHAR(255) NULL,
 tim_opname TINYINT NULL,
 payload LONGTEXT NOT NULL,
 PRIMARY KEY (id), KEY idx_batch_jenis (batch_id, jenis),
 CONSTRAINT fk_hasil_awal_batch FOREIGN KEY (batch_id) REFERENCES stockopname_hasil_batch(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS hasil_opname_adj (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 batch_id BIGINT UNSIGNED NOT NULL,
 source_row INT UNSIGNED NOT NULL,
 kode_barang VARCHAR(50) NOT NULL,
 nama_barang TEXT NOT NULL,
 expired_date DATE NOT NULL,
 qty BIGINT NOT NULL,
 qty_pcs BIGINT NOT NULL,
 qty_box BIGINT NOT NULL,
 input_by VARCHAR(100) NOT NULL,
 wilayah VARCHAR(100) NOT NULL,
 tim_opname TINYINT NOT NULL,
 PRIMARY KEY (id), KEY idx_batch (batch_id),
 CONSTRAINT fk_hasil_adj_batch FOREIGN KEY (batch_id) REFERENCES stockopname_hasil_batch(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
