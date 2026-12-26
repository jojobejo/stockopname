# Barang Qty 0: QR dan print tercentang

1. Klik card **Total Barang Qty 0** di Master Barang atau Master Opname. Petugas Stockopname juga dapat membuka **QR Manual → Daftar Barang Qty 0 & Print QR**.
2. Cari barang berdasarkan kode, nama, expired date, atau lot. Periksa identitas dan stok buku nol pada tabel.
3. Klik **Generate QR** pada satu barang. Gambar tampil di panel kanan; gunakan **Unduh QR** atau **Pratinjau Cetak**. Tombol **Lihat QR** tersedia untuk barang yang QR-nya siap.
4. Untuk beberapa barang, centang baris. Centang pada judul tabel memilih semua baris pada halaman aktif. Pilihan tetap tersimpan ketika berpindah halaman atau melakukan pencarian, maksimal 200 barang.
5. Klik **List Tercentang** untuk meninjau seluruh pilihan dan membatalkan centang barang yang tidak diperlukan. **Hapus Centang** mengosongkan seluruh pilihan.
6. Klik **Generate QR Tercentang** lalu tunggu laporan selesai. Jika sebagian gagal, perbaiki barang yang disebutkan dan jalankan kembali. QR yang sudah valid tetap digunakan.
7. Pilih **Pratinjau & Print QR Tercentang** untuk kartu QR dengan ukuran dan tampilan yang sama seperti QR biasa: **A4 portrait, 15 kartu per lembar (3 × 5)**, QR maksimal **48 × 48 mm**. Nama barang berada di atas QR dan expired date di bawahnya. **Print Daftar Tercentang** menampilkan daftar tabel dengan QR pada A4 landscape. Tombol cetak juga tersedia dari modal List Tercentang.
8. Periksa tampilan pratinjau lalu klik **Print**. Pilih ukuran kertas yang sesuai pada dialog printer.

Jika terdapat QR belum siap atau barang berubah dari Qty 0, sistem meminta perbaikan/muat ulang dan tidak mencetak sebagian pilihan secara diam-diam. Generate QR tidak mengubah stok buku. QR dapat dipindai melalui **Input Opname**; jumlah fisik baru dicatat saat petugas menyimpan hasil hitung.

Daftar ini bersumber dari master opname lokal. Tab **Data Master Opname Qty 0** untuk impor CSV tambahan tetap merupakan sumber terpisah. Pilihan centang di halaman cetak akan hilang jika halaman dimuat ulang atau ditutup.

## Tambah data stok Qty 0

1. Klik **Tambah Data Stok Qty 0** di sebelah **Kembali ke Master**.
2. Isi kode barang, nama barang, dan expired date. Lot boleh kosong (otomatis `0`). Isi dimensi/pcs per box jika diketahui; gunakan `0` jika belum tersedia.
3. Klik **Simpan Stok Qty 0**. Stok buku otomatis 0; form ini tidak menambahkan hasil hitung fisik. Barang langsung dicari pada tabel setelah disimpan.
4. Klik **Generate QR** pada barang baru, lalu unduh/cetak seperti biasa. Data dengan kode, expired date, dan lot yang sama tidak dapat ditambahkan berulang.

## Hapus item

1. Klik **Hapus Item** pada baris barang yang ingin dihapus.
2. Periksa kode, nama, expired date, dan lot pada konfirmasi. Batalkan bila salah barang.
3. Setelah konfirmasi, item yang belum digunakan dihapus dari master dan dari pilihan cetak. Jika barang tersebut sedang dipratinjau, gambar pratinjau ikut dibersihkan.

Item yang sudah digunakan oleh opname, request, pending, snapshot, atau histori tidak dapat dihapus dari halaman ini. Data hasil hitung tidak ikut dihapus. QR barang yang sudah dihapus tidak dapat digunakan lagi walaupun gambar atau label lamanya masih ada. Tombol **Hapus Centang** hanya mengosongkan pilihan cetak; tombol itu tidak menghapus data barang.
