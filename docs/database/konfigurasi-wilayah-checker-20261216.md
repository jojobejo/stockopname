# Perubahan data wilayah dan checker

## Skema dan cakupan

Tidak ada perubahan skema. Data memakai tabel InnoDB yang sudah tersedia: `tb_wilayah` dan `tb_karyawan`.

- ID wilayah 1–15 disesuaikan dengan lokasi pada gambar. ID 16–17 tetap tersedia dengan nama lama, tanpa penghapusan.
- Dibuat 30 akun checker sesuai tim/wilayah pada `docs/usage/akun-checker-20261216.csv`.
- `jobdesk=STOCKOPNAME`, `akses_lv=2`, `status=1`, departemen LOGISTIK. NIK teknis menggunakan pola `SO261216WxxTy`; nilai ini adalah identitas akun penugasan, bukan NIK kepegawaian yang diverifikasi HR.
- Password awal 1234 disimpan sebagai hash, tidak plaintext.
- Seed checker tidak mengubah data hasil opname, password akun lama, atau daftar cakupan supervisor `wilayah_id`. Penyesuaian supervisor selanjutnya sudah diterapkan melalui migrasi terpisah pada `docs/database/cakupan-supervisor-20261216.md`.

Nama ID 14 sebelumnya Gudang B 11-13 Bawah dan 11-3 Atas, sekarang Barang Promosi (H-1). Nama ID 15 sebelumnya Gudang C 1-3, sekarang Barang Rusak, Sparepart, Sampel, Gudang C (H-1). Sebelum eksekusi lokal tidak ditemukan hasil opname pada ID 14–17; konfigurasi supervisor masih mencakup ID tersebut. Lokasi lama 16 Barang Promosi dan 17 Barang Rusak, Sparepart, Sampel dipertahankan. Dengan demikian tabel akhir memiliki 17 baris, termasuk dua lokasi lama.

## Artefak dan eksekusi

Sumber data: `database/seeds/wilayah_checker_20261216.json`.

```powershell
# Membuat SQL dan CSV tanpa mengubah database
C:\xampp\php\php.exe scripts/seed_wilayah_checker.php

# Backup dan terapkan transaksi pada koneksi default application/config/database.php
C:\xampp\php\php.exe scripts/seed_wilayah_checker.php --apply
```

Gunakan runner PHP untuk pemeriksaan benturan username, NIK, dan akun pada `tb_users` jika tabel itu tersedia. Runner menolak username yang sudah dipakai penugasan berbeda. Pengulangan tidak menggandakan akun dan tidak mereset password yang sudah diganti. Nama wilayah diperbarui lagi sesuai seed ketika runner diulang.

SQL hasil generasi: `database/sql/20261216_wilayah_checker.sql`. File ini memuat transaksi, upsert wilayah dan insert akun jika username belum ada. SQL langsung tidak memiliki pemeriksaan konflik selengkap runner PHP; review kondisi target terlebih dahulu.

Runner menyimpan snapshot JSON kedua tabel sebelum transaksi pada `database/backups/wilayah-checker-*.json`. Folder diabaikan Git dan dilindungi `.htaccess` (`Require all denied`) karena snapshot berisi hash password akun. Pada server selain Apache, lindungi folder ini melalui konfigurasi web server sebelum menjalankan runner.

## Hasil lokal dan pemulihan

Eksekusi dilakukan pada database lokal `kiucoid_karismaerp`, bukan server produksi. Hasil awal 13 akun menjadi 43 akun; wilayah tetap 17 baris. Seluruh 30 password, role, tim, dan wilayah lolos tes model/autentikasi. Tidak ada perubahan hasil opname.

Jika pemulihan diperlukan, gunakan snapshot sebelum eksekusi: kembalikan nama wilayah berdasarkan ID, lalu hapus hanya akun baru dalam daftar CSV setelah memastikan belum memiliki aktivitas/hasil opname. Jangan melakukan restore seluruh tabel karyawan setelah ada perubahan akun lain. Backup tidak diterapkan ulang otomatis.
