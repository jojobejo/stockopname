# Cara Import Excel Pending Opname

> Pembaruan duplikat: hanya baris sumber identik yang diabaikan; qty berbeda tetap masuk. Lihat pending-impor-baris-identik.md. Pengelompokan stok tetap nama + expired.

> Aturan aktif: kelompok pending adalah nama barang + expired date saja. Kode barang diabaikan. Lihat pending-kelompok-nama-expired.md.

1. Login dengan akses admin, lalu buka **Barang Pending** (`admin/stockopname/barang-pending`).
2. Klik **Unduh Template Excel**.
3. Isi data mulai baris 2 pada sheet pertama. Pertahankan delapan kolom dan urutannya:

| Header | Isi |
| --- | --- |
| kd_faktur | Nomor/kode faktur, maksimal 100 karakter |
| tgl_transksi | Tanggal transaksi; contoh `2026-12-26` atau `26/12/2026` |
| kode_barang | Informasi kode sumber, boleh kosong, maksimal 50 karakter; pertahankan nol awal |
| nama barang | Wajib; nama sumber dipertahankan dan dicocokkan dengan master |
| expired date | Tanggal expired; contoh `2028-02-29` atau `29/02/2028` |
| qty | Total dalam PCS |
| qty_pcs | Jumlah PCS lepas |
| qty_box | Jumlah box |

4. Isi qty sebagai total pending dalam PCS, bilangan bulat positif. Kolom qty_pcs dan qty_box diabaikan dan boleh dikosongkan. Nilai qty langsung ditambahkan ke stok buku tanpa konversi dimensi.
5. Simpan sebagai `.xlsx`, maksimal 5 MB / 5.000 baris data. Kolom template sudah berformat teks. Saat menempel dari file lain, gunakan tempel nilai agar kode dan faktur tetap utuh.
6. Pilih file pada panel **Import Excel Pending Opname**, lalu klik **Import Excel**.
7. Periksa pesan hasil. Jika berhasil, daftar dan ringkasan diperbarui otomatis. Jika ada kesalahan, perbaiki baris yang disebut lalu unggah ulang; seluruh file yang gagal dibatalkan.

Impor menambahkan data baru. Faktur + nama barang + expired yang sama di file atau sudah tersimpan akan diabaikan, termasuk bila kode berbeda. Faktur berbeda tetap masuk meskipun nama dan expired sama. Pesan hasil menampilkan jumlah baris masuk dan diabaikan; gunakan tombol edit pada daftar untuk memperbaiki data lama. Jangan menekan impor ulang ketika proses sedang berjalan.

Pencocokan pada impor, status daftar, ringkasan, detail, dan dashboard menggunakan **nama barang + expired date**. Kode dan lot tidak membatasi stok pembanding. Nama diperiksa tanpa membedakan huruf besar/kecil, tanda `*` diabaikan, dan spasi awal/akhir dibuang; perbedaan penulisan lain perlu diperbaiki. Contoh nama yang sama pada dua kode dengan pending 10 dan 5 akan menghasilkan total pending 15 untuk expired yang sama.

Lot tidak ada di template dan diisi `-` saat impor. Data yang belum cocok nama + expired perlu dipetakan admin. Beberapa lot dengan nama + expired sama tetap dapat diimpor. Dimensi tidak memengaruhi qty pending. Input manual dan edit cukup mengisi Qty.

Pada input manual, pilih nama barang dan expired. Isi kode barang serta lot pada kolom informasi jika diperlukan. Saat mengedit, informasi kode/lot yang sudah tersimpan dipertahankan. Angka pending di setiap baris detail Master Opname adalah total kelompok nama + expired, sehingga jangan dijumlah ulang antar lot. Dashboard menghitung total kelompok tersebut satu kali.

Header `tgl_transksi` mengikuti template; sistem juga menerima `tgl_transaksi`, `nama_barang`, dan `expired_date` sebagai alias. Excel `.xls` perlu disimpan ulang sebagai `.xlsx`.
