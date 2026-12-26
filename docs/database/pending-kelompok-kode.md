# Identitas pending berdasarkan kode

> Riwayat aturan sebelumnya, sudah diganti. Aturan aktif: nama barang + expired date; kode diabaikan. Lihat pending-kelompok-nama-expired.md.

Tidak ada perubahan skema atau migrasi. Data pending historis tetap tersimpan. Perhitungan langsung membaca SUM(qty) per nama ternormalisasi + kode_barang + expired date; bukan qty_box atau qty_pcs. Kode kosong tidak dianggap wildcard. Kode yang tidak cocok master perlu diperbaiki lewat edit agar masuk stok pembanding yang tepat. Pemeriksaan kode mengikuti kolasi database. Tidak menjalankan pembaruan massal pada data bisnis.
