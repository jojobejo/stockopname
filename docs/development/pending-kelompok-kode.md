# Kelompok qty pending

> Riwayat aturan sebelumnya, sudah diganti. Aturan aktif: nama barang + expired date; kode diabaikan. Lihat pending-kelompok-nama-expired.md.

Koreksi aturan: qty dijumlah hanya untuk nama barang ternormalisasi + kode barang + expired yang sama. Faktur berbeda pada kelompok sama ikut dijumlah. Lot tidak membatasi kelompok.

Helper pencocokan pending digunakan oleh status daftar, ringkasan unmatched, detail Master Opname, dan ekspor. Dashboard dan monitoring mengelompokkan master, pending, dan pembanding opname berdasarkan kode + nama + expired. Impor memeriksa pasangan master termasuk kode. Identitas duplikat impor kini mencakup faktur + kode + nama + expired agar kode berbeda tidak hilang.

Verifikasi: php tests/stockopname_pending_code_group_test.php --database. Kode A buku 100 dengan pending 12+8 menghasilkan 120; kode B buku 100 dengan pending 7 menghasilkan 107. Kode tanpa pasangan master tidak masuk kelompok lain. Semua fixture di-rollback. Suite pencocokan nama lama mencatat aturan terdahulu; suite kelompok kode menjadi acuan aturan baru.
