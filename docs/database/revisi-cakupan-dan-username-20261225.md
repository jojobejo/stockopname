# Revisi cakupan supervisor dan username inputer

Tanggal: 25 Desember 2026. Diterapkan pada database lokal `kiucoid_karismaerp` di localhost.

## Data akhir

| Akun | Wilayah |
| --- | --- |
| supervisor1 | 1, 2, 3, 4 |
| supervisor2 | 5, 6, 7 |
| supervisor3 | 8, 9, 10 |
| supervisor4 | 11, 12, 13 |
| supervisor5 | Kosong, tidak ditugaskan |
| supervisor6 | Kosong, tidak ditugaskan |
| supervisor7 | 14, 15, tetap |
| supervisor | 1-15, tetap |

Username diperbarui: `nia` menjadi `nila14` (wilayah 14, Tim 1), `ahmad_w14` menjadi `ahmad14` (wilayah 14, Tim 2), `anam_w15` menjadi `anam15` (wilayah 15, Tim 1), dan `lia_w15` menjadi `lia15` (wilayah 15, Tim 2). Nama petugas Nia tidak diubah.

Pengguna mengonfirmasi bahwa cakupan supervisor5-6 dikosongkan dan supervisor7 tetap wilayah 14-15.

## Eksekusi dan verifikasi

Script CLI `scripts/reconfigure_opname_accounts_20261225.php --apply` memeriksa InnoDB, keunikan akun, bentrok tujuan di `tb_karyawan`/`tb_users`, jobdesk, tim dan wilayah. Perubahan menggunakan transaksi dan row lock. Script dapat dijalankan ulang dengan username baru yang sudah tersimpan tanpa membuat akun baru.

Hanya `tb_karyawan.wilayah_id` untuk enam supervisor dan `tb_karyawan.username` untuk empat inputer diubah secara eksplisit. ID akun, hash password, nama petugas, tim, wilayah inputer dan semua kolom lain diverifikasi tetap, kecuali timestamp otomatis `updated_at`. Tidak ada perubahan skema dan tidak ada perubahan transaksi opname.

Backup lengkap baris terdampak disimpan di luar web root, `C:\Users\bram\.codex\private-backups\stockopname\account-reconfiguration-*.json`. Eksekusi pertama memperbarui empat supervisor dan empat username; eksekusi kedua mengosongkan supervisor5-6 setelah konfirmasi. Gunakan backup pertama untuk memulihkan username/cakupan supervisor1-4 yang asli; gunakan backup kedua untuk cakupan supervisor5-6. Cocokkan ID akun sebelum memulihkan kolom yang diperlukan.

Artefak SQL untuk tinjauan: `database/sql/20261225_opname_account_reconfiguration.sql`. Untuk pengulangan operasional, gunakan CLI di atas yang memiliki pemeriksaan bentrok dan backup. Script/migrasi cakupan bertanggal 16 Desember adalah referensi lama dan tidak perlu dijalankan ulang.

Hasil pemeriksaan model/controller: wilayah 1-15 tercakup tepat satu supervisor area, supervisor5-6 tanpa cakupan, akun supervisor umum tetap mencakup semuanya. Login HTTP nyata keempat username baru berhasil dengan password `1234`; pilihan wilayah supervisor1 memuat tepat 1-4.

Jika memakai server lain, perubahan lokal ini tidak otomatis menyinkronkan database server tersebut. Petugas sebaiknya logout lalu login ulang setelah perubahan username. Penetapan akun pada Portal SSO eksternal, bila digunakan, perlu disesuaikan oleh administrator Portal dengan username baru.
