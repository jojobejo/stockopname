-- Migrasi Prasyarat Database Klien untuk Integrasi SSO Portal Karisma ERP
-- Aplikasi: stockopname
-- Tanggal: 2026-11-17

CREATE TABLE IF NOT EXISTS `stockopname_sso_identity_map` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `provider` varchar(50) NOT NULL DEFAULT 'karisma_portal',
  `auth_source` varchar(64) NOT NULL,
  `external_sub` varchar(191) NOT NULL,
  `portal_user_id` int(11) DEFAULT NULL,
  `portal_username` varchar(191) DEFAULT NULL,
  `portal_name` varchar(255) DEFAULT NULL,
  `client_account_username` varchar(191) NOT NULL,
  `local_user_table` varchar(64) NOT NULL DEFAULT 'tb_karyawan',
  `local_user_id` int(11) NOT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sso_provider_external_sub` (`provider`, `external_sub`),
  KEY `idx_sso_local_user` (`local_user_table`, `local_user_id`),
  KEY `idx_sso_client_account_username` (`client_account_username`),
  CONSTRAINT `fk_stockopname_sso_local_user` FOREIGN KEY (`local_user_id`) REFERENCES `tb_karyawan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stockopname_sso_audit_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_type` varchar(64) NOT NULL,
  `status` varchar(32) NOT NULL,
  `error_code` varchar(64) DEFAULT NULL,
  `external_sub` varchar(191) DEFAULT NULL,
  `portal_username` varchar(191) DEFAULT NULL,
  `client_account_username` varchar(191) DEFAULT NULL,
  `local_user_id` int(11) DEFAULT NULL,
  `event_id` varchar(64) DEFAULT NULL,
  `ip_address` varchar(64) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `message` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sso_audit_created_at` (`created_at`),
  KEY `idx_sso_audit_sub` (`external_sub`),
  KEY `idx_sso_audit_status` (`event_type`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tb_login_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_karyawan` int(11) DEFAULT NULL,
  `nik` varchar(50) DEFAULT NULL,
  `username` varchar(191) DEFAULT NULL,
  `ip_address` varchar(64) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `status` varchar(32) NOT NULL,
  `message` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_login_log_created_at` (`created_at`),
  KEY `idx_login_log_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
