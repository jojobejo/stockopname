# Impor pending dengan qty berbeda

Gunakan enam kolom utama: kd_faktur, tgl_transksi, kode_barang, nama barang, expired date, qty. Delapan kolom template lama tetap diterima; qty_pcs dan qty_box diabaikan.

Hanya baris dengan faktur, tanggal transaksi, kode, nama sumber, expired dan qty sama persis yang dilewati. Qty berbeda tetap masuk. Perbedaan kode membedakan baris sumber, tetapi stok buku tetap menjumlahkan qty berdasarkan nama + expired saja.

Untuk melengkapi impor lama yang hanya masuk 984 pada Spontan, unggah ulang file yang sama setelah pembaruan: bila empat baris lama masih identik dan belum diedit, empat dilewati dan lima yang kurang masuk, sehingga total menjadi 4968. Tidak perlu menghapus seluruh pending. Jika baris lama telah diedit, periksa dan rekonsiliasi dahulu agar tidak menggandakan data yang sudah berubah.

Total Spontan per expired: 01/09/2029 = 2040; 01/04/2030 = 624; 01/06/2030 = 2136; 01/07/2030 = 168. Total 4968 berlaku untuk Spontan, bukan seluruh produk pada file.
