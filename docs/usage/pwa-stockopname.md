# Memasang dan menggunakan PWA Stock Opname

## Persiapan

Buka alamat Stock Opname melalui HTTPS dengan sertifikat yang dipercaya perangkat. Pastikan perangkat dapat mengakses server. Untuk developer, `http://localhost/stockopname/` juga bisa digunakan; alamat HTTP berupa IP jaringan memerlukan konfigurasi HTTPS untuk fitur PWA.

## Android

1. Buka aplikasi menggunakan Chrome atau browser yang mendukung instalasi PWA.
2. Pada halaman login, ketuk **Pasang aplikasi di perangkat**. Tombol juga tersedia pada sidebar setelah login, termasuk menu mobile.
3. Ikuti dialog pemasangan. Jika dialog tidak tersedia, buka menu browser lalu pilih **Instal aplikasi** atau **Tambahkan ke layar utama**, bila tersedia.
4. Buka ikon **Stock Opname** di layar utama, lalu login seperti biasa.

## iPhone / iPad

1. Buka alamat aplikasi menggunakan Safari.
2. Pilih menu **Bagikan → Tambahkan ke Layar Utama**, lalu konfirmasi. Nama/letak menu dapat mengikuti versi sistem.
3. Buka ikon Stock Opname dan login. Tombol aplikasi menyediakan petunjuk bila browser tidak menyediakan dialog instalasi.

## Komputer

1. Buka aplikasi menggunakan Chrome atau Edge.
2. Klik **Pasang aplikasi di komputer** pada halaman login/sidebar atau gunakan ikon instalasi pada bilah alamat bila tersedia.
3. Konfirmasi, lalu buka Stock Opname melalui pintasan aplikasi.

Aplikasi meminta tampilan standalone. Tampilan akhir dan ketersediaan instalasi mengikuti dukungan browser. Pemasangan dilakukan melalui browser dan tidak membutuhkan APK. Tombol disembunyikan ketika aplikasi sedang dibuka dalam mode terpasang yang terdeteksi.

## Koneksi terputus

Pencatatan dan pembacaan stok tetap memerlukan koneksi server. Setelah service worker aktif, membuka halaman tanpa koneksi akan menampilkan halaman **Koneksi ke server terputus**. Sambungkan jaringan, lalu pilih **Coba lagi**.

Jika koneksi putus saat menekan simpan, periksa hasil pencatatan setelah tersambung sebelum mengirim ulang. Tidak ada penyimpanan transaksi offline atau sinkronisasi otomatis. Halaman offline baru tersedia setelah kunjungan online berhasil memasang service worker.

## Pembaruan dan diagnosis

- Tutup seluruh tab/jendela Stock Opname lalu buka kembali untuk menerima pembaruan worker yang sedang menunggu. Hindari menutup formulir yang belum disimpan.
- Bila tombol hanya menampilkan panduan, pastikan URL HTTPS benar, sertifikat tepercaya, dan browser mendukung pemasangan. Instalasi tetap bergantung pada browser.
- Bila aset gagal dimuat di belakang reverse proxy, minta administrator memeriksa `APP_BASE_URL` agar sesuai URL publik HTTPS.
- PWA tetap mengikuti sesi login aplikasi; jika sesi habis, login kembali.
