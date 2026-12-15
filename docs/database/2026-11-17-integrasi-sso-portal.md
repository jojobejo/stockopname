# Prasyarat Database Integrasi SSO Portal Karisma ERP — 17 November 2026

## Ringkasan Skema Database

Sesuai panduan **Dokumentasi API Integrasi Portal (`12 · Prasyarat Database`)**, data autentikasi/mapping SSO dipisahkan dari tabel user lokal (`tb_karyawan`) dan tidak pernah menyimpan `client_secret`, `code_verifier`, maupun authorization `code`.

File migrasi SQL: `database/sql/20261117_portal_sso_integration.sql`

### 1. Tabel `stockopname_sso_identity_map`
Menyimpan pemetaan satu-ke-satu antara klaim identitas Portal (`external_sub`) dan akun kerja lokal (`tb_karyawan.id`):
- `id` (`BIGINT UNSIGNED`, Primary Key, Auto Increment)
- `provider` (`VARCHAR(50)`, default `'karisma_portal'`)
- `auth_source` (`VARCHAR(64)`, contoh: `'tb_karyawan'` atau `'tb_users'`)
- `external_sub` (`VARCHAR(191)`, contoh: `'tb_karyawan:71'`)
- `portal_user_id` (`INT(11)`, nullable)
- `portal_username` (`VARCHAR(191)`, nullable)
- `portal_name` (`VARCHAR(255)`, nullable)
- `client_account_username` (`VARCHAR(191)`, username akun kerja lokal yang ditetapkan admin Portal)
- `local_user_table` (`VARCHAR(64)`, default `'tb_karyawan'`)
- `local_user_id` (`INT(11)`, Foreign Key ke `tb_karyawan.id` `ON DELETE CASCADE ON UPDATE CASCADE`)
- `last_login_at`, `created_at`, `updated_at` (`DATETIME`)
- **Constraint:** `UNIQUE KEY uq_sso_provider_external_sub (provider, external_sub)`

### 2. Tabel `stockopname_sso_audit_log`
Mencatat seluruh siklus autentikasi SSO (`sso_start`, `sso_callback`, `token_exchange`, `identity_mapping`, `identity_mapping_realigned`, `login_event`, `sso_check`, `logout`) secara aman tanpa menyertakan rahasia (`client_secret`, `code`, `code_verifier`):
- `id` (`BIGINT UNSIGNED`, Primary Key)
- `event_type`, `status`, `error_code`
- `external_sub`, `portal_username`, `client_account_username`, `local_user_id`
- `event_id` (64 karakter hex untuk korelasi `/api/sso/login-event`)
- `ip_address`, `user_agent`, `message`, `created_at`

### 3. Tabel `tb_login_log`
Menyimpan riwayat autentikasi umum (baik login lokal maupun SSO Portal).

## Cara Eksekusi Migrasi

```powershell
Get-Content .\database\sql\20261117_portal_sso_integration.sql | C:\xampp\mysql\bin\mysql.exe -u root kiucoid_karismaerp
```
