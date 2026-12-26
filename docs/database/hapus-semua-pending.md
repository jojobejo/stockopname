# Database hapus semua pending

Tidak membutuhkan perubahan skema. DELETE seluruh stockopname_pending dan pemulihan marker legacy pada stockopname_master_item berada dalam satu transaksi. Tidak memakai TRUNCATE atau reset ID. Saldo dasar dipulihkan dengan mengurangi pending_qty, pending_qty_box, pending_qty_pcs yang pernah tertanam, lalu menolkan marker. Saldo buku dasar dan baris master dipertahankan. Query dashboard/monitoring selanjutnya membaca pending kosong. Kegagalan membatalkan semua perubahan; tabel harus mendukung transaksi.
