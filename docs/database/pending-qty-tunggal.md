# Database pending: qty tunggal

> Aturan aktif: kelompok pending adalah nama barang + expired date saja. Kode barang diabaikan. Lihat pending-kelompok-nama-expired.md.

Tidak ada perubahan skema atau migrasi. Kolom legacy qty_box dan qty_pcs tetap ada untuk kompatibilitas, bernilai 0 pada impor baru serta simpan/edit pending. Data historis tidak diubah massal. Qty pending menggunakan SUM(qty); stok pembanding menggunakan qty buku dasar + pending qty, sekali per kelompok nama + expired. Tidak mengonversi ulang qty dari box, pcs, atau dimensi.
