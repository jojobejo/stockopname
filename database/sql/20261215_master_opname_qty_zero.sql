CREATE TABLE IF NOT EXISTS stockopname_master_qty_zero (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT,
 kode_barang VARCHAR(100) NOT NULL,
 nama_barang VARCHAR(255) NOT NULL,
 expired_date DATE NOT NULL,
 qty_lot INT UNSIGNED NOT NULL DEFAULT 0,
 p INT UNSIGNED NOT NULL DEFAULT 0,
 l INT UNSIGNED NOT NULL DEFAULT 0,
 t INT UNSIGNED NOT NULL DEFAULT 0,
 created_by VARCHAR(100) NOT NULL,
 created_at DATETIME NOT NULL,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uq_qty_zero_barang_expired (kode_barang, expired_date),
 KEY idx_qty_zero_nama (nama_barang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
