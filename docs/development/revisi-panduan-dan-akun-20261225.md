# Revisi panduan dan akun opname

Tanggal: 25 Desember 2026.

Perubahan menyesuaikan penugasan supervisor dan username berdasarkan instruksi pengguna. Tidak ada fitur atau tampilan aplikasi yang diubah. Data database didokumentasikan terpisah di `docs/database/revisi-cakupan-dan-username-20261225.md`.

## Sinkronisasi sumber dan panduan

- `docs/usage/akun-checker-20261216.csv` memuat empat username baru.
- `database/seeds/opname_username_overrides.json` menjadi sumber username khusus wilayah 14-15, dipakai generator `scripts/seed_wilayah_checker.php` agar seed tidak membuat ulang username lama. Nama petugas dan NIK tetap.
- Buku Word/PDF pada `docs/usage/panduan-mobile/` diperbarui menggunakan profil database terbaru. Tabel akun, penugasan supervisor, dan catatan username baru disesuaikan.
- Gambar halaman supervisor diambil ulang dari login supervisor1, dengan cakupan 1-4, memakai viewport ponsel dan penanda merah. Tidak ada transaksi contoh yang disimpan.

## Validasi

- `tests/supervisor_wilayah_test.php`: lulus terhadap model/controller dan database nyata; tidak ada wilayah 1-15 yang terlewat atau tumpang tindih antar supervisor area.
- `tests/wilayah_checker_test.php`: lulus untuk 30 akun, password, role, tim, wilayah, serta pengelompokan akun baru. Perubahan data uji di-rollback.
- Browser HTTP: login nila14, ahmad14, anam15, lia15 berhasil. Supervisor1 hanya mempunyai pilihan wilayah 1-4.
- DOCX diekspor melalui Microsoft Word; PDF dirender menggunakan Poppler untuk pemeriksaan layout, tabel akun dan cakupan terbaru.

Untuk menerapkan ulang konfigurasi ini gunakan `scripts/reconfigure_opname_accounts_20261225.php`, bukan migrasi cakupan lama 16 Desember.
