# Pengaturan cakupan supervisor dari aplikasi

Tanggal: 16 Desember 2026.

## Perilaku

Halaman `/master/wilayah` menambahkan bagian **Cakupan wilayah supervisor** dan pintasan **Atur cakupan supervisor**. Setiap akun dengan jobdesk `SUPERVISIOR_OPNAME` atau `SUPERVISOR_OPNAME` memiliki panel berisi nama, username, jumlah cakupan, ringkasan lokasi, dan checkbox lokasi yang sudah tersimpan. Superadmin membuka panel, memilih satu atau beberapa wilayah, lalu menekan tombol **Simpan cakupan [username]**. Pesan hasil tampil setelah redirect kembali ke bagian pengaturan.

Pilihan bersumber dari seluruh master `tb_wilayah`, termasuk lokasi baru yang ditambahkan dari halaman ini. Lokasi lama 16–17 masih tersedia di master dan dapat dipilih secara eksplisit; keduanya tidak otomatis ditambahkan ke cakupan. Lokasi boleh digunakan beberapa supervisor karena Admin Supervisor juga membutuhkan cakupan yang sama. Sistem tidak memaksa pembagian eksklusif dan tidak otomatis menambah cakupan ketika lokasi baru dibuat.

Minimal satu lokasi diperlukan per supervisor. Antarmuka belum menyediakan pengosongan seluruh cakupan; ini mencegah fallback `wilayah` tunggal di controller supervisi memberikan akses yang tidak terlihat dalam pilihan kosong.

## Implementasi dan keamanan

- `C_Wilayah::index()` memuat daftar supervisor. POST `/master/wilayah/supervisor/save` meneruskan perubahan ke model, lalu mengirim notifikasi.
- Guard superadmin berlaku pada seluruh metode, termasuk akses endpoint langsung. POST dan token session wajib; formulir juga mendukung CSRF global jika diaktifkan.
- `M_Wilayah::save_supervisor()` memverifikasi ID akun, role supervisor, daftar ID lokasi, keberadaan semua lokasi, kapasitas kolom, serta nilai cakupan awal untuk mendeteksi formulir usang. UPDATE juga membandingkan nilai awal secara atomik agar perubahan lain tidak tertimpa.
- ID diurutkan secara numerik dan duplikat dibuang. Nama dan atribut akun lain tidak diubah.
- Tidak memerlukan perubahan pada controller supervisi: cakupan dibaca dari profil database pada request berikutnya. Supervisor cukup memuat ulang halaman.

Detail penyimpanan dipisahkan di `docs/database/pengaturan-cakupan-supervisor-20261216.md`.

## Validasi

`tests/supervisor_configuration_test.php` menguji alur controller → model → database: pembaruan cakupan, normalisasi, penolakan akun non-supervisor, ID wilayah salah, pilihan kosong, payload tidak valid, konflik formulir lama, dan pembacaan langsung oleh controller supervisi. Semua perubahan uji di-rollback.

`tests/wilayah_http_test.php` menguji render formulir pada Apache lokal serta penolakan checker, GET dan token invalid pada endpoint baru. Tes pembagian awal `tests/supervisor_wilayah_test.php` juga lulus pada konfigurasi awal; tes pembagian awal ini bukan pemeriksaan kondisi wajib setelah superadmin mengatur pembagian khusus.

Pemeriksaan sintaks PHP lulus. Interaksi visual browser belum diuji; formulir menggunakan checkbox dan submit HTML standar tanpa ketergantungan JavaScript.
