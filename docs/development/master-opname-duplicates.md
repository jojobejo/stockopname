# Modul Duplikasi Master Opname

## Tujuan dan implementasi

Superadmin dapat memeriksa dan membersihkan kelompok duplikasi agar satu kelompok menyisakan satu baris master. Tab **Duplikasi Master Opname** tersedia di halaman Master Opname reguler, berdampingan dengan tab yang sudah ada.

- Model: `application/models/admin/M_Stockopname_duplicates.php`.
- View: `application/views/content/admin/stockopname_duplicates.php`.
- Controller: `ajax_master_duplicates_list` dan `ajax_master_duplicates_resolve` dalam `C_Stockopname`.
- GET `admin/stockopname/master_opname/duplicates/list?page=1`: daftar 10 kelompok per halaman beserta seluruh anggota kelompok.
- POST `admin/stockopname/master_opname/duplicates/resolve`: `keep_id`, `member_ids[]`, dan `action_token` sesi.

Kesamaan ditentukan oleh nama barang persis (perbandingan BINARY, termasuk kapitalisasi/spasi), nilai kolom `qty`, dan `expired_date`. Kode barang, lot, sumber, qty box/pcs, serta QR bukan bagian kunci duplikasi dan ditampilkan agar superadmin dapat memilih baris yang tepat. Kelompok mencakup seluruh sumber dan seluruh nilai qty di tabel master reguler, termasuk qty nol; tabel khusus master qty nol tidak termasuk.

Tombol mempertahankan baris pilihan dan menghapus semua anggota lain sekaligus, termasuk kelompok berisi lebih dari dua data. Qty tidak diakumulasi. Operasi mensyaratkan superadmin, metode POST, token aksi sesi, serta CSRF framework bila diaktifkan. Model menggunakan transaksi dan `SELECT ... FOR UPDATE`, membandingkan ulang daftar ID dengan daftar yang ditinjau pengguna, memeriksa jumlah penghapusan dan satu baris tersisa sebelum commit. Permintaan yang sudah kedaluwarsa ditolak. Riwayat input, pending, katalog, serta file QR tidak dihapus oleh modul ini.

Setelah operasi, daftar duplikasi, tabel utama, dan ringkasan dimuat ulang. Daftar memakai `.text()` untuk konten database. Pesan kegagalan jaringan meminta pengguna memuat ulang karena respons yang terputus belum membuktikan transaksi gagal.

## Penyederhanaan tampilan

Tabel lebar sepuluh kolom diganti kartu kelompok responsif. Bagian atas menampilkan nama, qty, tanggal ED dalam format DD/MM/YYYY, dan jumlah duplikat. Setiap anggota menampilkan ID/kode serta lot/sumber; qty box/pcs, pending, QR, dan tanggal dibuat ditempatkan dalam elemen native `details`. Seluruh nilai tetap ditampilkan sebagai teks aman.

Klik label baris atau radio untuk memilih data yang disimpan. Pilihan disorot hijau dengan label Disimpan dan ringkasan ID pada footer. Tombol Hapus N duplikat menunjukkan dampak tindakan sebelum konfirmasi. Konfirmasi tetap satu kali sebelum penghapusan permanen. Hasil operasi muncul sebagai pesan inline, menggantikan popup hasil; tombol menjadi Menghapus... dan input dinonaktifkan selama permintaan. Pagination disembunyikan bila hanya satu halaman dan kondisi kosong memiliki pesan tersendiri. CSS dibatasi ke tab duplikasi. Perubahan ini hanya pada presentasi, tanpa perubahan endpoint, kriteria duplikasi, atau database.

Validasi penyederhanaan: PHP lint dan pemeriksaan sintaks JavaScript inline lulus. Tampilan belum diverifikasi melalui sesi browser superadmin.

## Validasi

### Penghapusan semua kelompok

Tombol Hapus Semua Duplikasi mengambil GET `duplicates/bulk-preview`. Model membaca seluruh master terurut ID dan menghitung jumlah baris berlebih serta jumlah kelompok, tanpa batas pagination. Setiap kelompok mempertahankan ID terkecil; pilihan radio manual hanya berlaku pada penghapusan per kelompok. Kriteria kesamaan tetap nama persis, qty dan expired date. Fingerprint dari snapshot kolom ID/nama/qty/ED disimpan dalam sesi bersama token acak sekali pakai dan batas waktu 10 menit. UI hanya menerima jumlah serta token konfirmasi.

POST `duplicates/bulk-resolve` memerlukan superadmin, token aksi sesi, token preview aktif dan CSRF framework bila diaktifkan. Token preview dikonsumsi sebelum eksekusi. Dalam transaksi, seluruh baris dibaca ulang dengan FOR UPDATE; perubahan fingerprint membatalkan penghapusan walaupun jumlah duplikasi kebetulan tetap sama. ID berlebih dihapus dalam potongan 500 ID dalam satu transaksi. Jumlah terhapus, total tersisa, serta tidak adanya duplikasi diverifikasi sebelum commit. Kegagalan membatalkan seluruh potongan. UI menonaktifkan tombol/input selama proses dan menampilkan hasil inline. Tombol hapus semua mencakup seluruh halaman.

Uji tambahan memakai tabel sementara: jumlah lintas halaman, qty nol/negatif, ID terkecil dipertahankan, data unik tetap, snapshot kedaluwarsa, pengulangan, tidak ada duplikasi, 501 penghapusan melintasi batas potongan, rollback semua penghapusan bila potongan kedua gagal, penolakan akses/token/preview kedaluwarsa, dan konsumsi token. Data operasional tidak dibersihkan otomatis saat pengembangan.

`C:\xampp\php\php.exe tests/master_opname_duplicates_test.php`

Pengujian memakai tabel TEMPORARY InnoDB dalam koneksi terpisah: kelompok tiga baris menjadi satu, baris pilihan dan qty tetap, beda nama/kapitalisasi/spasi/qty/ED tidak terhapus, qty nol, pagination, penolakan daftar ID berubah, pengulangan hapus, akses non-superadmin, metode/token tidak valid. Tabel master operasional tidak dimutasi oleh pengujian. PHP lint dijalankan pada semua file PHP yang diubah; JavaScript inline diperiksa sintaksnya. Endpoint HTTP tanpa sesi mengarah ke Auth. Pengujian visual melalui sesi superadmin browser belum dilakukan.

Perubahan dipasang secara terarah pada workspace `stockopname` dan instalasi URL yang diminta, `stockopname_dev`, tanpa mengganti file controller/view/routing utuh dari satu checkout ke checkout lainnya. Catatan database terpisah di `docs/database/master-opname-duplicates.md`; panduan di `docs/usage/master-opname-duplicates.md`.
