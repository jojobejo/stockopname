# Hapus semua pending

Halaman Barang Pending menyediakan tombol Hapus Semua Data Pending dengan dialog konfirmasi cakupan seluruh data lintas pencarian/halaman. Endpoint POST admin/stockopname/barang-pending/delete-all mengikuti guard akses dashboard pending dan memerlukan confirmation=HAPUS SEMUA. Tombol dinonaktifkan selama request. Setelah sukses form dan pencarian direset, daftar/ringkasan dimuat ulang. Aktor dan jumlah penghapusan dicatat di log aplikasi.

Validasi: php tests/stockopname_pending_delete_all_test.php --database memakai tabel sementara, memeriksa hapus semua, saldo dasar, tabel kosong, serta rollback kegagalan sinkronisasi. Tidak menjalankan hapus semua pada tabel bisnis.
