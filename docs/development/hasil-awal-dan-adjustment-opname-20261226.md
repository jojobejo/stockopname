# Hasil awal dan adjustment opname

## Tujuan dan perilaku

Superadmin dapat menyimpan hasil stock opname sebagai arsip yang tetap konsisten ketika input, master buku, atau pending berubah. Adjustment Excel menjadi hasil tersendiri yang dibandingkan terhadap stok buku pada arsip awal terpilih. Pengguna dapat melihat perubahan persentase match tanpa kehilangan hasil awal.

- Monitoring: tombol **Simpan Hasil Stock Opname** tepat sesudah **Data Opname**.
- Sidebar: **Adjustment Opname**, khusus superadmin pada sidebar statis maupun dinamis.
- Panel **Stockopname Result — Hasil Tersimpan** tersedia di Monitoring dan Adjustment.
- Pilihan **Hasil Awal / Adjustment** dan batch mengatur kartu Tim 1/2 serta dua grafik donat.
- Kartu monitoring yang lama tetap memakai data berjalan dan diberi judul **Monitoring Input Aktif (Data Berjalan)**. Pilihan hasil tersimpan hanya mengatur panel hasil tersimpan; tabel monitoring aktif dan ekspor monitoring tetap data berjalan.
- Halaman adjustment menyediakan template XLSX, upload, dan DataTables server-side untuk sembilan kolom input dari batch hasil terpilih.

## Implementasi

- Controller terpisah `application/controllers/admin/C_Stockopname_hasil.php` mewarisi autentikasi monitoring dan memeriksa superadmin pada semua endpoint, termasuk template, daftar, result, import, dan simpan.
- Model `application/models/admin/M_Stockopname_hasil.php` menyimpan snapshot dan menghitung perbandingan pada data beku.
- Parser `application/libraries/Stockopname_adjustment_excel.php` mengikuti reader XLSX lokal yang sudah tersedia; tanpa dependency baru.
- View `stockopname_adjustment.php`, partial `stockopname_hasil_panel.php`, dan `assets/js/stockopname-hasil.js` memakai Chart.js serta DataTables lokal.
- Mutation membutuhkan POST dan token sesi khusus tindakan; token CSRF CodeIgniter juga diteruskan bila proteksi global diaktifkan.
- Nama/file/user dari database dirender sebagai teks. Kolom DataTables memakai renderer teks.
- Footer bersama diperbaiki dengan menambahkan penutup callback `$(function () { ... });` yang sebelumnya hilang dan menyebabkan `Unexpected end of input`.

## Aturan perhitungan

Identitas mengikuti monitoring yang ada: nama barang dengan `*` dibuang, trim, collation `utf8mb4_general_ci`; kode barang bersifat deskriptif. Perbandingan detail mengelompokkan nama dan expired date, tanpa lot karena header Excel yang diminta tidak memiliki kolom lot. Payload snapshot sumber tetap menyimpan lot dan seluruh kolom aslinya.

Stok pembanding diambil dari fungsi `monitoring_master_opname_expired_export_rows()` yang sudah menghitung buku + pending serta mengurangi marker pending pada master agar pending tidak terhitung dua kali. Angka pembanding tersebut ikut dibekukan. Pending yang belum terpetakan tetap diarsipkan sebagai data sumber, tetapi tidak ditambahkan ke stok barang yang belum cocok, mengikuti monitoring yang ada.

Qty tim dijumlahkan untuk setiap identitas. Match memerlukan setidaknya satu baris input tim dan qty tim sama dengan qty buku. Belum input dengan stok buku nol tetap dianggap belum match. Result keseluruhan memakai **Tim 1 ATAU Tim 2** yang match. Progress menghitung jumlah nama barang unik yang sudah diinput per tim dibanding jumlah nama dalam gabungan buku dan input. Barang tambahan di input tetap disajikan dengan qty buku nol.

Satu file adalah **seluruh data adjustment untuk batch tersebut**, bukan patch otomatis atas input awal. Beberapa baris barang/expired/tim yang sama diperbolehkan karena dapat berasal dari wilayah/inputer berbeda; qty dijumlahkan. Import ulang membuat batch baru, tidak menambahkan ke batch sebelumnya. Pilihan batch dan metadata filename/waktu memastikan versi bisa dibedakan.

## Validasi Excel

Hanya `.xlsx`, maksimal upload 5 MB, isi arsip maksimal 32 MB, maksimal 1.000 entri ZIP dan 5.000 baris data. Header baris 1 harus mengikuti sembilan kolom template; huruf besar/kecil dan spasi/underscore header dinormalisasi. Formula, XML entity/DOCTYPE, header salah, kolom tambahan berisi nilai, dan file kosong ditolak.

Kode barang wajib diisi, maksimal 50 karakter; nama maksimal 1.000; Input By dan Wilayah maksimal 100 dan wajib diisi. Tim Opname harus 1/2 atau Tim 1/Tim 2. Kuantitas berupa integer 0–2147483647. Qty adalah total pcs; bila box nol Qty harus sama dengan Qty Pcs, bila box positif selisih Qty dengan Qty Pcs harus positif dan habis dibagi Qty Box. Validasi ini memeriksa konsistensi satu baris; tidak mengubah Qty dengan dimensi master barang. Tanggal menerima YYYY-MM-DD, DD/MM/YYYY, dan serial Excel termasuk kalender 1904. Kode dengan nol awal harus disimpan sebagai teks di Excel.

## Verifikasi lokal

Runtime PHP 7.4.33 dan Chrome headless:

```powershell
C:\xampp\php\php.exe tests/stockopname_hasil_test.php --database
C:\xampp\php\php.exe tests/stockopname_hasil_http_test.php
node tests/stockopname_hasil_browser_test.mjs
```

- Unit/parser: sembilan kolom, kode nol awal, tanggal lokal/serial, qty nol, penolakan formula dan nilai tidak valid, progress dan match OR.
- Database: collation nama termasuk aksen, paging/search, import ulang batch terpisah, pemilihan baseline, rollback kegagalan insert.
- Snapshot: ketiga sumber lengkap, payload lot, pending hanya sekali, hasil tetap setelah sumber berubah. Pengujian snapshot memakai tabel TEMPORARY yang hanya hidup pada koneksi pengujian; tidak mengganti sumber permanen.
- HTTP: login, seluruh endpoint menolak Admin Stockopname/Admin Logistik/Checker/Supervisor, render superadmin, token, input invalid, unduh XLSX.
- Browser: halaman PHP sebenarnya, grafik donat, pilihan sumber, DataTables dengan teks berbahaya yang di-escape, letak tombol, render desktop/mobile, tanpa error JavaScript. Data result pada tes visual menggunakan fixture respons HTTP; persistensi dan perhitungan asli diuji terpisah pada tes database.

Tidak ada data opname bisnis yang disimpan oleh pengujian. Tabel baru dibuat di database lokal. Rincian migrasi terpisah di dokumentasi database; panduan operator terpisah di dokumentasi usage.
