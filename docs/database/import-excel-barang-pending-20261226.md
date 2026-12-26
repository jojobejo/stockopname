# Database Import Excel Pending Opname

> Pembaruan: pending kini hanya menggunakan qty langsung. Kolom qty_pcs/qty_box Excel diabaikan; penyimpanan baru menggunakan nol pada kolom legacy. Ketentuan konversi dimensi di bawah adalah riwayat sebelumnya. Lihat pending-qty-tunggal.md.

Tanggal: 26 Desember 2026. Tabel tujuan: `stockopname_pending`.

| Header Excel | Kolom penyimpanan |
| --- | --- |
| kd_faktur | kd_do; juga kd_faktur bila kolom legacy tersedia |
| tgl_transksi / tgl_transaksi | tgl_transaksi, memakai tanggal dari Excel |
| kode_barang | kode_barang |
| nama barang / nama_barang | nama_barang dari sumber, dipakai sebagai identitas setelah normalisasi |
| expired date / expired_date | expired_date; juga exp_date bila tersedia |
| qty | qty |
| qty_pcs | qty_pcs |
| qty_box | qty_box |

Kode barang dan lot hanya informasi. Kode sumber dipertahankan walaupun berbeda dari master yang cocok. Template tidak memiliki kolom lot sehingga impor menggunakan lot `-`; input manual mempertahankan lot yang diisi. `created_by` dan `updated_by` diisi dari session aktor. `input_at` diisi waktu impor jika kolom legacy tersedia. Kolom waktu audit mengikuti default database.

## Identitas dan agregasi pending

Seluruh pencocokan menggunakan nama barang ternormalisasi + expired date. Normalisasi nama mengikuti dashboard: `TRIM(REPLACE(CONVERT(nama_barang USING utf8mb4) COLLATE utf8mb4_general_ci, '*', ''))`. Tanggal menggunakan helper `exp_key()` yang sama. Kode, lot, faktur, dan tanggal transaksi tidak membatasi pencocokan stok; faktur tetap dipakai untuk pemeriksaan duplikasi transaksi impor.

Master dan pending masing-masing diagregasi per nama + expired sebelum dihitung sebagai `qty sistem = qty buku + pending`. Pending dari beberapa kode/lot dijumlah sekali. Status daftar dan hitungan unmatched memakai syarat yang sama; nomor master yang ditampilkan hanyalah perwakilan (MIN id), bukan foreign key untuk membatasi stok.

Total pending pada setiap baris detail Master Opname adalah total kelompok nama + expired, sehingga nilai yang sama dapat tampil pada beberapa kode/lot. Jangan menjumlah ulang kolom tersebut lintas baris detail. Dashboard/monitoring sudah mengagregasi kelompok sekali.

Penyeragaman pencocokan ini **tidak membutuhkan perubahan skema, migrasi, atau penulisan ulang kode/lot historis**. Tidak ada resync massal data bisnis yang dijalankan. Mekanisme kompatibilitas tanggal di bawah berasal dari fitur impor Excel.

## Kompatibilitas skema

Database lokal telah memiliki `tgl_transaksi` dan kolom legacy yang diperlukan; pengujian lulus tanpa migrasi skema lokal baru. Untuk instalasi dengan tabel pending yang belum memiliki tanggal transaksi, `ensure_pending_tables()` kini menyediakan penambahan kompatibilitas berikut, mengikuti mekanisme pemeliharaan tabel yang sudah digunakan aplikasi:

```sql
ALTER TABLE stockopname_pending
ADD tgl_transaksi DATE NULL DEFAULT NULL AFTER kd_do;
```

Tidak menambah kolom bernama `tgl_transksi`; itu adalah header impor. Baris lama tidak di-backfill tanggalnya. Tidak ada tabel baru atau perubahan pada sumber database eksternal. Tidak ada skrip migrasi manual yang perlu dijalankan pada database lokal yang diverifikasi.

## Konsistensi transaksi

Seluruh validasi file, master, dan duplikasi dilakukan sebelum insert. Insert batch dan sinkronisasi pending memakai transaksi yang sama. Kegagalan penyimpanan membatalkan seluruh perubahan impor. Tabel terkait harus mendukung transaksi (InnoDB; sudah diperiksa di lokal). Sinkronisasi menggunakan `sync_pending_keys()` yang sudah ada sehingga mengikuti konsep pending stok pembanding saat ini.

Impor merupakan penambahan data, bukan upsert. Kombinasi faktur + nama barang ternormalisasi + expired yang sudah ada diabaikan, termasuk bila kode atau lot berbeda. Pemeriksaan duplikasi nama dalam file memakai bobot kolasi database yang sama dengan pencocokan dashboard. Tidak menambah unique index, karena tabel historis juga digunakan alur input manual. Pemeriksaan aplikasi ini tidak menjamin penolakan duplikat jika dua permintaan impor identik berjalan bersamaan; operasionalkan satu unggahan pada satu waktu.

Pengujian `tests/stockopname_pending_name_matching_test.php --database` mencakup suite impor, memasukkan fixture dalam transaksi luar, menonaktifkan DDL otomatis selama tes, dan me-rollback seluruh fixture. Contoh verifikasi: dua master 100 + 100 pada kode/lot berbeda dengan pending 12 + 12 + 12 menghasilkan qty sistem 236, bukan 272. Data bisnis tidak diimpor selama verifikasi. HTTP test hanya melakukan pembacaan dan unggahan yang dipastikan ditolak.
