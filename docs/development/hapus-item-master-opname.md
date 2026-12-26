# Hapus item Master Opname

Tombol Hapus tersedia di kolom aksi setiap baris pada `admin/stockopname/master_opname`, termasuk item QR manual. Tombol menampilkan konfirmasi berisi nama, kode, expired date, dan lot. Request menggunakan ID baris; tidak menghapus seluruh kelompok barang.

Endpoint `POST admin/stockopname/master_opname/delete-item` memerlukan Superadmin atau Admin Stockopname, token aksi sesi yang valid, dan ID positif. Controller `ajax_delete_master_barang_item` memanggil `M_Stockopname::delete_master_barang_item`.

Pemeriksaan relasi dan transaksi memakai fungsi internal yang sama dengan hapus item Qty 0. Perbedaannya, endpoint ini menerima semua qty. Item yang masih dirujuk oleh opname, input manual, request, pending, snapshot Zahir, atau recycle bin ditolak. Setelah berhasil, tabel dan ringkasan dimuat ulang serta pilihan cetak item dihapus. Tombol dinonaktifkan selama request.

Uji integrasi: `C:\xampp\php\php.exe tests/stockopname_master_delete_item_test.php`. Fixture menggunakan tabel sementara per koneksi, mencakup relasi source ID dan identitas termasuk lot kosong, penolakan snapshot/histori, penghapusan tepat satu ID, ID hilang, serta kompatibilitas fungsi Qty 0.
