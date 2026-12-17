# Konfigurasi wilayah dan akun checker

Tanggal: 16 Desember 2026.

## Tujuan dan perilaku

Superadmin dapat mengelola nama lokasi dari sidebar **Master User → Konfigurasi Wilayah**, URL `/master/wilayah`. Halaman baru menyediakan tambah dan ubah nama lokasi, serta tabel checker Tim 1 dan Tim 2. ID wilayah tetap ketika nama diubah agar relasi input opname dan akun tidak terputus. User selain superadmin menerima HTTP 403 pada halaman maupun endpoint simpan. User tanpa login diarahkan ke Auth.

POST `/master/wilayah/save` membutuhkan token acak yang terikat pada session, memeriksa metode HTTP, ID, nama wajib, batas 100 karakter, dan nama duplikat tanpa membedakan kapital. Semua nilai tampilan di-escape. Jika CSRF global diaktifkan, formulir turut menyertakan token CI.

Pilihan wilayah pada User Management sekarang bersumber dari `tb_wilayah` dan menampilkan nama lokasi. Pemilihan tim/wilayah akun lama mempertahankan jobdesk dan akses legacy ketika ID referensi ternormalisasi belum tersedia. Konfigurasi penugasan akun dilakukan melalui User Management; user perlu login ulang setelah penugasan berubah.

## Sumber data dan keputusan

Referensi visual: `WhatsApp Image 2026-12-15 at 09.34.42.jpeg`. Hanya kolom Checker yang dibuat menjadi akun. Kolom Pelaksana tidak dibuatkan akun karena permintaan berfokus pada checker. Nila (kelompok 9) berbeda dari Nia (kelompok 14).

Satu akun aplikasi memiliki satu nilai tim dan wilayah. Karena itu dibuat 30 akun untuk 30 penugasan. Nama checker menjadi username huruf kecil. Penugasan kedua Ahmad, Anam, dan Lia memakai `ahmad_w14`, `anam_w15`, dan `lia_w15`. Role akun adalah `STOCKOPNAME` agar login menuju input opname; bukan role checker bongkaran logistik. Akses numerik 2, status aktif, password awal 1234 di-hash menggunakan `password_hash`. Akun lama tidak direset atau dihapus.

Wilayah 1–15 disesuaikan dengan kelompok pada gambar. Wilayah lama 16–17 dipertahankan sebagai referensi lama. Cakupan supervisor kemudian disesuaikan melalui pekerjaan lanjutan, dijelaskan pada `docs/development/cakupan-supervisor-20261216.md`; seluruh supervisor kini hanya mencakup lokasi 1–15.

## Implementasi

- Controller `application/controllers/master/C_Wilayah.php` dan model `application/models/master/M_Wilayah.php`.
- View `application/views/content/master/wilayah/index.php`, route dan sidebar utama.
- Integrasi pilihan lokasi pada controller/view User Management.
- Seed, transaksi, backup dan SQL dijelaskan terpisah di dokumentasi database.

## Validasi

`C:\xampp\php\php.exe tests/wilayah_checker_test.php` memeriksa 15 nama lokasi, 30 autentikasi dan penugasan, password benar/salah, status akun, tambah/ubah nama, duplikasi dan input tidak valid. Perubahan data uji selalu di-rollback.

`C:\xampp\php\php.exe tests/wilayah_http_test.php` memeriksa respons HTTP aplikasi lokal: redirect tanpa login, 403 untuk checker, render superadmin, penolakan GET/token invalid, dan opsi lokasi di User Management. Session uji terisolasi dan dibersihkan. Tes ini memerlukan Apache lokal dan konfigurasi session files bawaan.

Pemeriksaan sintaks PHP dijalankan pada file yang ditambahkan/diubah. Pengujian HTTP tidak mencakup pemeriksaan visual browser atau interaksi JavaScript.
