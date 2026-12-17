# Pengaturan penugasan checker

Tanggal: 16 Desember 2026.

## Perilaku dan penggunaan

Halaman **Master User → Konfigurasi Wilayah** (`/master/wilayah`) menyediakan pintasan **Atur penugasan checker** dan tabel **Pengaturan tim dan wilayah checker**. Daftar mencakup seluruh akun dengan jobdesk `STOCKOPNAME`, termasuk akun lama di luar seed 30 checker.

Superadmin memilih Tim 1 atau Tim 2 dan satu lokasi pada baris akun, kemudian menekan **Simpan penugasan**. Nama dan username ditampilkan agar akun dengan nama sama dapat dibedakan. Tiap baris mempunyai form tersendiri; dropdown terhubung menggunakan atribut HTML `form`, sehingga penyimpanan tidak memerlukan JavaScript. Hanya baris yang disimpan yang diperbarui.

Pilihan wilayah bersumber dari seluruh `tb_wilayah`, termasuk lokasi baru dan lokasi lama 16–17. Akun tanpa tim/lokasi yang valid ditampilkan dengan pilihan kosong dan wajib diberi nilai valid sebelum disimpan. Tidak ada aturan satu checker per pasangan tim/wilayah; beberapa akun dapat bekerja pada pasangan yang sama.

Setelah berhasil, halaman dimuat ulang dan tabel **Daftar lokasi dan checker** ikut mengikuti penugasan terbaru. Checker harus logout dan login ulang sebelum melanjutkan input karena tim/wilayah dibaca dari session. Hasil opname terdahulu tidak dipindahkan.

## Implementasi

- Controller `C_Wilayah` memuat daftar checker dan menyediakan POST `/master/wilayah/checker/save`.
- Model `M_Wilayah::checkers()` dan `save_checker()` membaca akun serta menyimpan tim/wilayah. Guard superadmin, metode POST, dan token session yang sama dengan pengaturan supervisor berlaku pada endpoint baru. Form mendukung token CSRF global saat diaktifkan.
- Model memvalidasi akun berjobdesk `STOCKOPNAME`, tim 1/2, dan keberadaan lokasi. Nilai awal tim dan wilayah dibandingkan sebelum dan saat UPDATE untuk menolak formulir usang.
- Nama, username, role dan password tidak menjadi bagian pembaruan.

Penyimpanan database dijelaskan terpisah pada `docs/database/pengaturan-penugasan-checker-20261216.md`.

## Validasi

`tests/checker_configuration_test.php` menguji controller → model → database: pembaruan tim/wilayah, atribut lain tetap, perubahan tabel rekap, session login baru memakai penugasan terbaru, penolakan data invalid dan akun non-checker, serta konflik formulir usang. Semua perubahan uji di-rollback.

`tests/wilayah_http_test.php` menguji render formulir dan penolakan akses checker, GET, serta token invalid pada endpoint baru. Tes pengaturan supervisor juga lulus setelah perubahan ini. Pemeriksaan sintaks PHP lulus. Pemeriksaan visual/interaksi browser belum dilakukan.
