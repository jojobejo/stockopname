# Master Opname Qty 0 — database

Tanggal: 15 Desember 2026.

## Skema

Migrasi: `database/sql/20261215_master_opname_qty_zero.sql`.
Tabel baru: `stockopname_master_qty_zero` (InnoDB, utf8mb4).

| Kolom | Fungsi |
| --- | --- |
| id | Primary key internal tabel tambahan; bukan ID master utama |
| kode_barang | Kode barang, maksimal 100 karakter |
| nama_barang | Nama barang, maksimal 255 karakter |
| expired_date | Tanggal kedaluwarsa |
| qty_lot | Saldo awal nol; divalidasi 0 pada impor aplikasi |
| p, l, t | Panjang, lebar, tinggi bilangan bulat nonnegatif; produk menjadi isi per box |
| created_by, created_at, updated_at | Jejak pembuat dan waktu impor/pembaruan |

Unique key `(kode_barang, expired_date)` membuat impor ulang memperbarui nama dan dimensi, tanpa duplikasi pasangan. created_by/created_at dipertahankan pada pembaruan. Tersedia index nama. Kolasi kode tidak membedakan huruf besar/kecil. Tabel tidak memiliki foreign key ke master lokal agar barang tambahan dapat diinput tanpa tersedia di Zahir/master lokal.

Tidak ada perubahan struktur tabel lama. Master tambahan tidak disalin ke `stockopname_master_item` atau `tb_master_barang_all`. Operator yang menyimpan input tetap menulis ke tabel hasil/manual yang sudah digunakan aplikasi; referensi source_id 0 mencegah ID tabel tambahan dianggap sebagai ID master utama. Impor ulang mengubah pilihan untuk input selanjutnya; hasil opname yang sudah tersimpan mempertahankan snapshot sebelumnya.

## Pemasangan dan verifikasi

1. Jalankan SQL migrasi pada database tujuan sebelum membuka tab baru. SQL memakai CREATE TABLE IF NOT EXISTS dan dapat dijalankan ulang.
2. Deploy berkas aplikasi. Tidak ada auto-DDL melalui request pengguna; tab memberi informasi migrasi jika tabel belum tersedia.
3. Jalankan `C:\xampp\php\php.exe tests/stockopname_qty_zero_test.php` untuk validasi pada database terkonfigurasi. Opsi `--migrate` menerapkan migrasi terlebih dahulu. Pengujian memakai kode acak dan rollback transaksi untuk seluruh data uji.
4. Verifikasi melalui Superadmin: impor satu CSV, periksa daftar dan XLSX. Gunakan operator untuk memastikan pilihan tanggal dan perhitungan box/pcs.

Migrasi telah diterapkan pada database lokal terkonfigurasi pada sesi pengembangan 15 Desember 2026. Impor/upsert dan rollback data uji lulus. Tidak ada data bisnis CSV yang diimpor dalam sesi ini.

Untuk membatalkan deployment, kembalikan berkas aplikasi terlebih dahulu. Simpan backup tabel tambahan bila telah berisi data operasional sebelum memutuskan penghapusan tabel. Hasil opname yang sudah dimasukkan tidak otomatis terhapus.

## Pembaruan penyajian nama dan expired date

Tidak ada perubahan skema tambahan. Query input manual menggabungkan nama dari `stockopname_master_item` dan `stockopname_master_qty_zero`, melakukan deduplikasi nama sebelum pagination, lalu menggabungkan expired date unik per nama. Nama disamakan tanpa membedakan kapitalisasi, spasi tepi dan tanda `*`; kode yang berbeda tetap dapat mengacu ke satu pilihan nama.

Saat tanggal yang sama tersedia pada kedua sumber, baris master opname diprioritaskan; urutan kode lalu ID menentukan pilihan jika masih ada beberapa baris. Dimensi dan identitas baris yang ditampilkan/dipakai saat simpan mengikuti urutan yang sama. Query hanya membaca data master; tidak menghapus atau menggabungkan baris database secara fisik. Tabel utama menyumbangkan source_id asli, sedangkan master qty 0 memakai 0. Pengujian integrasi tambahan menggunakan transaksi dengan rollback seluruh fixture master utama/tambahan.

## Pembaruan Opname Request

Selector request kini memakai query gabungan/deduplikasi yang sama dengan manual. Tidak ada perubahan skema atau migrasi tambahan. Karena tanggal request dapat berupa tanggal baru, resolver request memilih satu baris perwakilan berdasarkan nama, dengan prioritas sumber master opname, lalu kode dan ID. Dropdown membawa dimensi dari baris perwakilan yang sama untuk perhitungan box. Saat simpan, server membaca ulang kode/dimensi tersebut, memakai expired date yang diajukan dan no_lot otomatis `0`, dan menulis antrean melalui alur request sebelumnya dengan source_id 0. Uji transaksi mencakup nama yang hanya tersedia pada qty 0 dan kesesuaian dimensi saat nama tersedia di kedua sumber; semua data uji di-rollback.


Kolom nomor lot di form Opname Request telah dihapus. Request baru menyimpan string `0` pada kolom `no_lot` di tabel antrean melalui controller; tidak ada perubahan skema/migrasi dan tidak ada pembaruan data request lama. Pengujian mencakup request tanpa parameter lot serta pengabaian nomor lot kiriman form lama.

## Pilihan expired date Opname Request

Tidak ada perubahan skema tambahan. Request menggunakan query expired date gabungan per nama yang sudah tersedia untuk manual. Tanggal disajikan unik dan diurutkan. Saat tanggal yang diminta tersedia pada master, resolver mengambil baris pasangan nama/tanggal beserta kode dan dimensi; bila belum tersedia, resolver menggunakan baris perwakilan nama dan menerima tanggal baru yang valid. Nomor lot tetap otomatis `0` dan request tetap disimpan ke antrean, bukan hasil opname langsung. Data uji integrasi untuk opsi gabungan dibatalkan melalui rollback.

## Hasil verifikasi ulang penulisan request

`tests/stockopname_request_integration_test.php` memverifikasi engine InnoDB sebelum memulai transaksi. Fixture berisi satu tanggal yang berulang pada dua lot master utama dan satu baris master qty 0, serta satu tanggal khusus qty 0. Endpoint menyajikan tanggal unik. Penulisan controller ke tabel antrean diuji untuk tanggal kedua sumber dan tanggal baru 15/03/2029; pembacaan kembali membuktikan expired_date, no_lot string 0, status Request Master Item, kode, dimensi, dan total qty sesuai. Parameter nomor lot palsu tidak memengaruhi nilai 0 yang disimpan. Data master dan tiga request uji dibatalkan lalu diperiksa kembali setelah rollback. Tidak ada perubahan skema atau data operasional yang dipertahankan.

## Kompatibilitas panjang kode hasil pemeriksaan modul

Validasi impor kode dibatasi 50 karakter sesuai kapasitas kode_barang pada stockopname_master_manual_item dan stockopname_opname. Kapasitas fisik tabel tambahan tetap VARCHAR(100); tidak diperlukan migrasi atau penyesuaian data lama. Audit langsung 15 Desember 2026: 7.333 baris, seluruh qty_lot 0, pasangan kode/expired date tidak duplikat, kode terpanjang 10 karakter dan tidak ada kode melebihi 50 karakter. Pengujian daftar/pagination/import menggunakan fixture unik di dalam transaksi dan seluruh fixture di-rollback.
