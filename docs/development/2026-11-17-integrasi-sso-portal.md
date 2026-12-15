# Integrasi SSO Portal Karisma ERP (`stockopname`) — 17 November 2026

## Ringkasan Pengembangan

Integrasi Single Sign-On (SSO) aplikasi **Stockopname** dengan **Portal Karisma ERP** (`https://portal.karismaerp.com`) telah diimplementasikan menggunakan metode **Authorization Code + PKCE (`S256`)** sesuai spesifikasi dokumentasi Portal.

### Parameter Integrasi
- **App Code (`client_id`)**: `stockopname`
- **Base URL Portal**: `https://portal.karismaerp.com`
- **URL Peluncuran Production**: `https://stockopname.karismaerp.com/sso/login`
- **Callback HTTPS Terdaftar**: `https://stockopname.karismaerp.com/sso/callback`
- **Metode PKCE**: `S256` (masa berlaku state & authorization code: `120 detik`, sekali pakai)

## Daftar File & Modul

1. **Konfigurasi SSO**: `application/config/portal_sso.php`
   - Memuat konfigurasi `client_id`, `client_secret`, `launch_url`, `callback_url`, endpoint Portal, timeout TLS/cURL, serta daftar modul default katalog klien.
   - Mendukung override dari environment variables (`PORTAL_BASE_URL`, `PORTAL_CLIENT_ID`, `PORTAL_CLIENT_SECRET`, `PORTAL_LAUNCH_URL`, `PORTAL_CALLBACK_URL`, `PORTAL_CA_BUNDLE`) maupun file lokal `application/config/portal_sso.local.php` (di-ignore di Git).
2. **Library Adapter SSO & PKCE**: `application/libraries/Portal_sso.php`
   - Pembuatan `state`, `code_verifier`, dan `code_challenge` (`S256`).
   - Konsumsi transaksi callback sekali pakai (`consume_callback_transaction`) dengan pemeriksaan waktu kedaluwarsa (`120 detik`) dan pencocokan `state` waktu-konstan (`hash_equals`).
   - Pertukaran authorization code dari backend ke `POST https://portal.karismaerp.com/api/sso/token`.
   - Pengiriman konfirmasi histori login ke `POST https://portal.karismaerp.com/api/sso/login-event` dengan `event_id` 64 karakter hex.
   - Pemeriksaan kesiapan SSO ke `POST https://portal.karismaerp.com/api/sso/check`.
   - Manajemen katalog modul aplikasi klien ke `/api/client/modules` menggunakan HTTP Basic Auth (`app_code:client_secret`).
3. **Model Autentikasi & Pemetaan Identitas**: `application/models/M_Auth.php`
   - Pencarian akun kerja lokal (`tb_karyawan`) yang cocok **persis** (`exact match`) dengan `client_account_username`.
   - Menolak otomatis apabila akun lokal tidak ditemukan (0 match), ganda (>1 match), berstatus nonaktif (`status != 1` atau `status_karyawan != 'AKTIF'`), atau memiliki role/level akses tidak sah (`jobdesk = 'Pilih'` atau kosong).
   - Tidak pernah membuat akun baru secara otomatis dan tidak pernah memakai fallback `username` Portal.
   - Menyelaraskan tabel `stockopname_sso_identity_map` secara terkontrol bila admin Portal mengubah penetapan akun kerja untuk `sub` yang sama.
4. **Controller & Routing**: `application/controllers/Auth.php` & `application/config/routes.php`
   - `GET /sso/login` (alias: `/sso/start`, `/auth/sso/start`): membersihkan identitas session lokal lama, merotasi session ID, menerbitkan transaksi PKCE, dan me-redirect browser ke `/sso/authorize` Portal.
   - `GET /sso/callback` (alias: `/auth/sso/callback`): memvalidasi `state`, menukar `code`, memetakan akun lokal, merotasi session ID, mencatat `login-event`, dan mengarahkan pengguna ke modul sesuai role lokal.
   - `GET /api/session`: mengembalikan status dan profil session lokal dalam format JSON tanpa mengekspos rahasia/token Portal.
   - `POST /auth/logout` & `GET /logout`: membersihkan seluruh identitas session lokal dan merotasi session ID.
   - `POST /sso/check` & `POST /sso/modules/sync`: endpoint diagnostik kesiapan SSO dan sinkronisasi katalog modul khusus Superadmin/Admin.
5. **Tampilan Login**: `application/views/content/login/body.php`
   - Menyediakan tombol **Login dengan Portal Karisma ERP (SSO)** menuju route `/sso/login`.

## Tata Cara Penggunaan & Deployment Production

1. Jalankan migrasi SQL pada database:
   `database/sql/20261117_portal_sso_integration.sql`
2. Pada server production (`https://stockopname.karismaerp.com`), pastikan:
   - Ekstensi PHP `curl`, `openssl`, dan `json` aktif.
   - Sertifikat CA HTTPS terpercaya tersedia untuk koneksi keluar ke `https://portal.karismaerp.com`.
   - Variabel environment (`PORTAL_CLIENT_SECRET`, `APP_BASE_URL=https://stockopname.karismaerp.com/`) atau `application/config/portal_sso.local.php` telah disiapkan.
3. Di Portal Admin (`/admin/portal-app-access`), pastikan aplikasi `stockopname` memiliki:
   - URL Peluncuran: `https://stockopname.karismaerp.com/sso/login`
   - Callback HTTPS: `https://stockopname.karismaerp.com/sso/callback`
   - Penetapan satu akun kerja lokal (`client_account_username` yang ada di `tb_karyawan`) untuk setiap user yang diberi akses.
