# Penyesuaian cakupan supervisor — 16 Desember 2026

## Perubahan

Tidak ada perubahan skema. Hanya kolom `tb_karyawan.wilayah_id` pada delapan username supervisor yang disesuaikan. Password, role, tim, wilayah tunggal dan hasil opname tetap. `updated_at` mengikuti perilaku otomatis database.

Pemetaan mempertahankan pembagian area fisik sebelumnya: supervisor6 menangani Gudang B; supervisor7 menangani promosi, barang rusak/sparepart/sampel, dan Gudang C yang kini terkonsolidasi ke lokasi 14–15.

| Akun | Nama | Cakupan lama | Cakupan baru |
|---|---|---|---|
| supervisor1 | Riza | 1,2 | 1,2 |
| supervisor2 | Arini | 3,4 | 3,4 |
| supervisor3 | Vita | 5,6,7 | 5,6,7 |
| supervisor4 | Evi | 8,9 | 8,9 |
| supervisor5 | Kurniawan | 10,11,12 | 10,11,12 |
| supervisor6 | Diana | 13,14 | 13 |
| supervisor7 | Stockopname | 15,16,17 | 14,15 |
| supervisor | Admin Supervisor | 1–17 | 1–15 |

Lokasi lama 16–17 tetap berada di master untuk mempertahankan referensi lama, tetapi dikeluarkan dari cakupan delapan akun tersebut. Seluruh lokasi aktif 1–15 tercakup tepat satu supervisor area; Admin Supervisor mencakup semuanya.

## Artefak dan eksekusi

SQL: `database/sql/20261216_supervisor_wilayah.sql`. UPDATE dibatasi berdasarkan username dan role supervisor, tanpa mengubah kolom akun lainnya secara eksplisit.

```powershell
# Pratinjau dan validasi, tidak menulis data
C:\xampp\php\php.exe scripts/update_supervisor_wilayah.php

# Backup, transaksi, UPDATE dan verifikasi sebelum commit
C:\xampp\php\php.exe scripts/update_supervisor_wilayah.php --apply

# Verifikasi profil database dan cakupan yang dibaca controller aplikasi
C:\xampp\php\php.exe tests/supervisor_wilayah_test.php
```

Runner memvalidasi keberadaan 15 lokasi, delapan akun unik dengan role supervisor, dan engine InnoDB. Baris akun dikunci selama backup dan update. Backup hanya memuat ID, username, nama, jobdesk dan cakupan lama, pada `database/backups/supervisor-wilayah-*.json`; folder dilindungi `.htaccess` dan diabaikan Git. Kegagalan verifikasi me-rollback transaksi.

Sudah diterapkan pada database lokal `kiucoid_karismaerp`. Tes menggunakan model dan metode controller sebenarnya: seluruh delapan profil sesuai, wilayah 16–17 tidak tercakup, dan 15 lokasi memiliki cakupan lengkap tanpa tumpang tindih antar-supervisor area.

Untuk pemulihan, gunakan snapshot sebelum eksekusi dan kembalikan hanya `wilayah_id` berdasarkan ID/username yang sesuai. Tidak perlu restore seluruh tabel karyawan.
