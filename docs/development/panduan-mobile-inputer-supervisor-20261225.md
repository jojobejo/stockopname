# Panduan mobile inputer dan supervisor

Tanggal: 25 Desember 2026.

## Hasil

- Buku Word dan PDF, 16 halaman, di `docs/usage/panduan-mobile/`.
- Gambar aplikasi asli dari browser Microsoft Edge headless, viewport ponsel 390 × 844 CSS pixel, skala 2; form request memakai tinggi 980 agar seluruh isian terlihat.
- Kotak dan nomor merah ditambahkan sebagai overlay dokumentasi saat screenshot. Kode aplikasi tidak diubah untuk pengambilan gambar.
- Urutan SOP: scan QR terlebih dahulu; input manual bila QR tidak menghasilkan data yang benar; Opname Request bila manual juga gagal menemukan data yang benar.
- Lampiran 30 akun inputer untuk 15 wilayah, dua tim per wilayah, dan delapan akun supervisor.

## Sumber yang diperiksa

`application/controllers/admin/C_Stockopname.php`, `application/views/content/admin/stockopname_input_mobile.php`, `stockopname_supervisor.php`, `stockopname_supervisor_tracking.php`, `stockopname_history_input.php`, `docs/usage/akun-checker-20261216.csv` dan profil akun aktif pada database lokal.

Panduan mengikuti perilaku versi yang diperiksa: input manual berhasil langsung masuk hasil opname; request menunggu proses admin; form request memakai pilihan tanggal atau tanggal baru dan tidak meminta nomor lot manual. Pada halaman supervisor, kartu request menampilkan status menunggu admin. Handler lama yang masih terdapat dalam kode tidak dijadikan petunjuk penggunaan bila tombolnya tidak tersedia pada tampilan.

## Validasi

- Nama, username, tim, wilayah dan status 30 akun inputer pada CSV dicocokkan dengan database. Password `1234` diverifikasi terhadap penyimpanan password akun tersebut.
- Delapan akun supervisor diverifikasi setelah perubahan password yang secara eksplisit diminta pengguna. Login nyata `dewi` dan `supervisor1` berhasil.
- QR `MB|106|2031-03-01` dipakai melalui jalur lookup aplikasi untuk gambar hasil pencarian; kamera fisik ponsel tidak diuji.
- Tidak menyimpan, menghapus atau mengafirmasi transaksi opname contoh. Histori dan daftar request kosong ditampilkan apa adanya.
- DOCX diekspor menggunakan Microsoft Word melalui COM, lalu PDF dirender dengan pypdfium2 dan Poppler. Setiap halaman diperiksa; Poppler digunakan untuk mengonfirmasi glyph yang tidak konsisten pada preview pypdfium2. Jumlah halaman dan daftar akun diperiksa dari hasil akhir: 16 halaman, 11 gambar, 30 username inputer dan delapan supervisor.
- Runtime LibreOffice tidak tersedia dalam paket lokal; digunakan Microsoft Word yang telah terpasang.

Script penyusunan berada di `scratch/user-guide/build_guide.py`; gambar sumber berada di subfolder `images`. Skrip PHP penunjang dibatasi CLI. Snapshot akun untuk penyusunan disimpan di luar web root di folder backup privat, bukan pada folder publik aplikasi. Bukti render berada di `scratch/user-guide/render` dan bukan bagian buku.

Perubahan database didokumentasikan terpisah di `docs/database/reset-password-supervisor-20261225.md`. Tidak ada perubahan fitur atau skema aplikasi untuk pembuatan panduan ini.
