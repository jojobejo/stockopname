# Tambah Manual Master Opname Buku

Route: `admin/stockopname/master_opname`.

Tombol `Tambah Manual Master Opname Buku` berada tepat setelah `Export Excel Master Opname` pada panel Upload Master Opname. Tombol membuka modal `modalTambahMaster` dan tersedia bagi Superadmin serta Admin Stockopname, mengikuti hak akses halaman dan endpoint yang sudah ada.

Implementasi menggunakan pencarian `master_opname/item-search` dan penyimpanan `master_opname/create` yang sudah tersedia. Kode, nama, dan dimensi mengikuti barang terpilih dari Master Barang. Pengguna mengisi expired date, no. lot, qty pcs, dan qty box. Total qty buku ditampilkan otomatis dengan rumus `(qty box × dimensi) + qty pcs`; server tetap menghitung ulang dari sumber barang saat menyimpan.

Validasi penyimpanan mencakup barang sumber, tanggal valid, qty bilangan bulat nonnegatif dengan minimal satu qty positif, dimensi positif, serta penolakan kombinasi kode/expired/lot yang sudah ada. No. lot opsional: modal tidak mewajibkan pengisian dan endpoint create menerima nilai kosong. Setelah berhasil, modal ditutup dan tabel serta ringkasan dimuat ulang. Tombol simpan dinonaktifkan selama request untuk mencegah submit berulang. Pencarian tertunda dibatalkan ketika modal ditutup dan pilihan serta qty direset.

Dokumentasi database: `docs/database/tambah-manual-master-opname-buku.md`. Panduan penggunaan: `docs/usage/tambah-manual-master-opname-buku.md`.
