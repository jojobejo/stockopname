# QR persiapan HTTPS — 16 Desember 2026

QR publik `assets/pwa/qr-persiapan-https.png` membuka URL:

`http://10.10.10.26/stockopname/pwa-setup.html`

Menggunakan HTTP untuk tahap awal agar HP dapat mengunduh dan memasang CA sebelum membuka aplikasi HTTPS. Setelah CA dipercaya, halaman persiapan menyediakan tautan HTTPS serta petunjuk instalasi PWA.

Gambar dihasilkan secara lokal menggunakan library QR yang sudah tersedia pada `application/libraries/stockopnameqr/qrcode.php`, dengan koreksi kesalahan M, modul hitam/putih berukuran 12 piksel, dan quiet zone empat modul. Tidak memakai layanan QR eksternal. QR hanya memuat URL halaman persiapan, tanpa kredensial atau sertifikat.

Pengguna memindai gambar menggunakan kamera HP yang terhubung ke jaringan kantor. QR tidak mengubah pengaturan HP atau memasang sertifikat secara otomatis. Jika IP server berubah, buat ulang QR dengan URL server yang baru.

Verifikasi: gambar PNG berhasil dibuat, ditinjau secara visual, dan URL tujuan mengembalikan HTTP 200 dari server lokal. Pemindaian langsung dengan kamera HP belum diuji.

Tidak ada perubahan database atau migrasi SQL.
