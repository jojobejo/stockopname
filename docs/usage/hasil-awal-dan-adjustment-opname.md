# Panduan simpan hasil dan adjustment opname

Modul hanya dapat diakses **Superadmin**.

## Simpan hasil awal

1. Buka **Stockopname → Monitoring** (`admin/stockopname/monitoring`).
2. Periksa input opname, master buku, dan pemetaan pending.
3. Tekan **Simpan Hasil Stock Opname**, tepat di sebelah **Data Opname**.
4. Isi nama yang mudah dikenali, misalnya `Opname 26 Desember - Sebelum Adjustment`.
5. Tunggu hingga batch muncul pada panel **Stockopname Result — Hasil Tersimpan**.

Simpanan mencakup seluruh input opname, master opname buku, dan master pending saat disimpan. Perubahan data berjalan sesudah simpan tidak mengubah hasil tersimpan. Batch baru dapat dibuat untuk sesi berikutnya.

## Import adjustment

1. Buka menu sidebar **Adjustment Opname**.
2. Download **Template Excel** dan isi sembilan kolom pada sheet pertama:

| Kode Barang | Nama Barang | Expired Date | Qty | Qty Pcs | Qty Box | Input By | Wilayah | Tim Opname |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 000123 | Barang Contoh | 2028-02-29 | 12 | 2 | 1 | opname1 | 1 | 1 |

3. Simpan sebagai `.xlsx`. Format kode sebagai teks untuk menjaga nol di depan. Jangan gunakan formula; tempel hasil sebagai nilai.
4. Pilih **Stok buku dari hasil awal**. Pilihan ini menentukan master buku/pending pembanding.
5. Pilih file dan tekan **Import Adjustment**. Batas file 5 MB dan 5.000 baris data.
6. Setelah berhasil, pilihan result otomatis berpindah ke batch adjustment baru. List input tampil pada DataTables dan dapat dicari, diurutkan, serta dipaginasi.

Qty adalah **total pcs**, bukan jumlah box. Contoh di atas berarti 1 box berisi 10 pcs + 2 pcs = 12 total pcs. Untuk stok nol isi ketiga Qty dengan 0. Jika tidak ada box, Qty sama dengan Qty Pcs. Tim Opname hanya 1 atau 2 (Tim 1/Tim 2 juga diterima). Nama, kode, Input By, Wilayah, dan tanggal wajib diisi. Tanggal dapat berupa YYYY-MM-DD, DD/MM/YYYY, atau tanggal Excel.

**Satu file berisi seluruh data adjustment untuk satu hasil**, bukan hanya perubahan sebagian barang. Barang yang tidak ada di file dianggap belum diinput pada hasil adjustment tersebut. Import ulang menghasilkan batch baru; file sebelumnya tetap tersedia. Bila barang/expired/tim muncul di beberapa wilayah, qty baris tersebut dijumlahkan.

## Pilih dan baca result

Di Monitoring atau Adjustment, pilih **Sumber result → Hasil Awal / Adjustment**, kemudian batch yang diinginkan.

- **All Barang** membandingkan total per nama barang.
- **By Expired Date** membandingkan nama barang + expired date. Tidak membedakan lot karena template tidak memiliki kolom lot.
- Dua donat menampilkan Match/Not Match; match keseluruhan berarti Tim 1 **atau** Tim 2 cocok dengan stok buku.
- **Result Tim 1 / Tim 2** menampilkan progress input, match all barang, dan match by expired date masing-masing tim.
- Pending yang cocok ditambahkan ke stok buku sesuai perhitungan monitoring. Periksa peringatan pending belum terpetakan sebelum menyimpan hasil awal.
- Metadata menunjukkan pembuat, waktu, jumlah input, file dan nomor hasil awal pembanding.

Kartu/tabel pada bagian **Monitoring Input Aktif (Data Berjalan)** serta tombol ekspor monitoring tetap menampilkan data berjalan. Untuk melihat hasil tersimpan gunakan panel hasil tersimpan dan list pada halaman Adjustment.

Jika template/header/nilai tidak valid, pesan menampilkan penyebab atau nomor baris; perbaiki file lalu ulangi. Bila muncul pesan tabel hasil belum tersedia, administrator server perlu menjalankan migration sesuai dokumentasi database. Jika koneksi terputus saat simpan/import, periksa daftar batch terlebih dahulu sebelum mencoba lagi.
