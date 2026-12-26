# Reset password supervisor untuk panduan pengguna

Tanggal: 25 Desember 2026.

## Otorisasi dan ruang lingkup

Pengguna secara eksplisit meminta: “ganti password seluruh supervisor menjadi 1234 dan gunakan itu”. Perubahan diterapkan pada database lokal yang dipakai checkout `C:\xampp\htdocs\stockopname`, yaitu `kiucoid_karismaerp` pada localhost.

Delapan username: `supervisor`, `supervisor1`, `supervisor2`, `supervisor3`, `supervisor4`, `supervisor5`, `supervisor6`, `supervisor7`.

## Pelaksanaan

- Target dipilih berdasarkan username dan jobdesk supervisor; jumlah wajib tepat delapan sebelum perubahan.
- Password baru disimpan menggunakan PHP `password_hash('1234', PASSWORD_DEFAULT)`, bukan teks biasa.
- Perubahan dilakukan dalam transaksi dengan row lock. Semua password diverifikasi menggunakan `password_verify` sebelum commit.
- Hanya kolom password diubah secara eksplisit. Kolom timestamp otomatis mengikuti perilaku tabel. Username, role, cakupan wilayah, tim dan data opname tidak diubah.
- Backup ID, username dan hash lama disimpan di luar web root: `C:\Users\bram\.codex\private-backups\stockopname\supervisor-password-*.json`.
- Hasil: delapan akun diperbarui dan diverifikasi. Login nyata `supervisor1` dengan password baru berhasil.

Tidak ada perubahan skema atau migrasi DDL. Password inputer tidak diubah. Perubahan ini tidak mengklaim pembaruan pada server lain atau salinan database lain.

## Pemulihan

Administrator dapat mengambil backup privat terbaru yang sesuai waktu pelaksanaan, mencocokkan ID dan username, lalu memulihkan hash lama ke `tb_karyawan.password` dalam transaksi. Hash backup tidak dimasukkan ke dokumentasi maupun panduan pengguna.

Dokumentasi pembuatan buku terpisah di `docs/development/panduan-mobile-inputer-supervisor-20261225.md`.
