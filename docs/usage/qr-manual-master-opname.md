# Panduan QR Manual

1. Login sebagai **Superadmin**, **Admin Stockopname**, **Logistik/akun stockopname**, atau petugas dengan peran **STOCKOPNAME**.
2. Buka `admin/stockopname/master_opname`, atau klik **QR Manual** dari halaman **Input Opname**. Petugas STOCKOPNAME mendapat halaman khusus QR Manual; akun Logistik mendapat tombol pada halaman master barang.
3. Klik **QR Manual**.
4. Isi **Kode barang**, **Nama barang**, dan **Expired date** sesuai barang fisik.
5. Klik **Simpan & Buat QR**. Master tampil di daftar dengan status **QR manual siap**.
6. Klik **Unduh QR** untuk menyimpan gambar atau **Cetak QR** pada hasil penyimpanan. Admin juga dapat memakai tombol **Cetak** pada baris master tersebut.
7. Petugas membuka **Input Opname**, memindai QR, memeriksa identitas barang, lalu mengisi jumlah fisik dan menyimpan hasilnya. Akun petugas harus mempunyai tim dan wilayah yang valid.

Stok buku awal master manual adalah **0**, lot otomatis **0**. Gunakan **qty pcs**; qty box memerlukan dimensi yang valid. Menyimpan master belum berarti memasukkan hasil hitung fisik.

Kode barang dengan nol awal tetap disimpan utuh. Pengiriman ulang tiga isian yang sama memakai QR yang sama. Jika kode dan expired date sudah terdaftar dengan nama berbeda atau pada master biasa, periksa data existing terlebih dahulu.

Jika file QR hilang, isi ulang tiga data identik lewat **QR Manual** untuk membuat kembali gambar yang sama. Jika identitas master diubah setelah QR dicetak, QR lama ditolak. Periksa dan pulihkan identitas yang benar sebelum digunakan; jangan memakai label lama untuk barang berbeda.
