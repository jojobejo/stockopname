# Menambah Manual Master Opname Buku

1. Masuk sebagai Superadmin atau Admin Stockopname, lalu buka **Master Opname** (`admin/stockopname/master_opname`).
2. Pada panel **Upload Master Opname**, klik **Tambah Manual Master Opname Buku** di samping **Export Excel Master Opname**.
3. Ketik minimal dua karakter nama atau kode barang, lalu pilih dari hasil pencarian. Kode, nama, dan dimensi terisi otomatis mengikuti Master Barang.
4. Isi **Expired date**, **Qty pcs**, dan **Qty box**. **No. lot** opsional dan boleh dikosongkan. Isi minimal salah satu qty lebih dari nol. **Total qty buku (pcs)** dihitung otomatis. Contoh: dimensi 24, qty box 2, dan qty pcs 3 menghasilkan total 51 pcs.
5. Klik **Simpan Master**. Setelah berhasil, modal ditutup dan data halaman diperbarui.

Jika barang belum ditemukan atau dimensinya belum valid, lengkapi Master Barang terlebih dahulu. Kombinasi kode barang, expired date, dan no. lot yang sudah ada akan ditolak; periksa data sebelumnya agar tidak membuat duplikat.

Data ini menjadi stok buku. Untuk membuat QR gunakan fungsi Generate QR Code; untuk mencatat hasil hitung fisik gunakan Input Opname.
