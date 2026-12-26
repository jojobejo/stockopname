# Panduan konfigurasi wilayah dan login checker

## Superadmin

Halaman sekarang dibagi menjadi tab **Lokasi**, **Checker**, dan **Supervisor**. Setiap daftar mempunyai pencarian. Tab Checker juga menyediakan filter tim dan tombol **Tampilkan lebih banyak**. Formulir tetap dapat digunakan tanpa JavaScript, dengan semua bagian tampil sekaligus.

1. Login sebagai superadmin.
2. Buka sidebar **Master User → Konfigurasi Wilayah**.
3. Untuk lokasi baru, isi **Nama lokasi** lalu **Simpan wilayah**.
4. Untuk mengganti nama, klik **Ubah** pada baris lokasi, ubah isian, lalu simpan. ID wilayah tidak berubah.
5. Tabel memperlihatkan akun checker Tim 1 dan Tim 2 pada masing-masing lokasi.
6. Untuk memindahkan penugasan, klik **Atur penugasan checker** di halaman yang sama. Pilih tim 1/2 dan nama lokasi pada baris akun, lalu klik **Simpan penugasan**. Minta user logout dan login ulang.

Nama lokasi wajib unik dan maksimal 100 karakter. Wilayah 16–17 adalah data lama yang dipertahankan dan sudah dikeluarkan dari cakupan supervisor.

## Supervisor

Untuk mengubah cakupan langsung dari aplikasi:

1. Login sebagai superadmin, buka **Master User → Konfigurasi Wilayah**.
2. Klik **Atur cakupan supervisor** atau gulir ke bagian **Cakupan wilayah supervisor**.
3. Klik nama supervisor untuk membuka pilihannya. Ringkasan menampilkan cakupan yang tersimpan.
4. Centang lokasi yang ditangani dan hapus centang lokasi yang tidak lagi ditangani. Pilih minimal satu lokasi.
5. Klik **Simpan cakupan [username]**. Pastikan pesan berhasil tampil.
6. Supervisor memuat ulang halaman **Supervisi Opname** untuk menggunakan cakupan baru.

Satu lokasi boleh dicakup beberapa supervisor. Lokasi baru perlu ditambahkan ke cakupan secara manual. Seluruh lokasi master tersedia, termasuk lokasi lama 16–17; pilih keduanya hanya jika diperlukan. Jika muncul pesan cakupan sudah berubah, muat ulang halaman lalu pilih kembali sesuai konfigurasi terbaru.

Pembagian awal berikut dapat diubah melalui pengaturan tersebut:

Cakupan terbaru per 25 Desember 2026: supervisor1 wilayah 1–4, supervisor2 wilayah 5–7, supervisor3 wilayah 8–10, supervisor4 wilayah 11–13, supervisor7 wilayah 14–15. Cakupan supervisor5 dan supervisor6 dikosongkan sehingga keduanya tidak ditugaskan. Akun `supervisor` (Admin Supervisor) tetap mencakup seluruh wilayah 1–15. Muat ulang halaman **Supervisi Opname** untuk membaca cakupan terbaru. Password supervisor tetap `1234`. Pengosongan supervisor5–6 diterapkan melalui pembaruan database yang diminta pemilik; formulir pengaturan biasa tetap mensyaratkan minimal satu lokasi.

## Checker

Untuk menambahkan akun baru:

1. Klik **Tambah checker** pada header Konfigurasi Wilayah, atau buka tab **Checker** dan panel **Tambah akun checker**.
2. Isi nama dan username unik. Username otomatis menjadi huruf kecil; gunakan 2–50 karakter huruf, angka, atau garis bawah, diawali huruf/angka.
3. Pilih Tim 1/Tim 2 dan wilayah/lokasi yang sesuai.
4. Klik **Buat akun checker** dan pastikan pesan berhasil tampil. Akun langsung tersedia pada daftar checker dan rekap lokasi.
5. Checker login memakai username tersebut dan password awal **1234**.

Jika username sudah digunakan, pilih username lain. Saat validasi gagal, isian tetap tersedia untuk diperbaiki. Indikator progres membantu memastikan empat isian wajib lengkap.

Superadmin dapat mengubah penugasan melalui **Konfigurasi Wilayah → Pengaturan tim dan wilayah checker**:

1. Temukan akun berdasarkan nama dan username. Perhatikan username untuk nama yang sama seperti Ahmad, Anam dan Lia.
2. Pilih Tim 1 atau Tim 2, lalu satu wilayah/lokasi.
3. Klik **Simpan penugasan** pada baris akun tersebut dan periksa pesan berhasil.
4. Checker logout dan login ulang, kemudian memastikan tim/lokasi pada halaman Input Opname sudah benar.

Perubahan hanya berlaku pada akun yang disimpan. Hasil opname lama tetap menggunakan penugasan saat dicatat. Jika muncul pesan penugasan sudah berubah, muat ulang halaman untuk mengambil konfigurasi terbaru. Lokasi lama 16–17 tersedia bila memang perlu dipilih; lokasi baru yang ditambahkan juga muncul otomatis.

Tombol simpan penugasan/cakupan akan aktif ketika pilihan diubah, disertai indikator **Perubahan belum disimpan**. Klik tombol simpan sebelum meninggalkan halaman; perubahan belum tersimpan tidak diterapkan.

Gunakan username pada [daftar akun](akun-checker-20261216.csv), semuanya huruf kecil. Password awal seluruh akun baru: **1234**. Setelah login, periksa tim dan nama wilayah pada halaman Input Opname sebelum mencatat barang.

Daftar akun CSV dan tabel di bawah merupakan pembagian awal; penugasan terkini mengikuti pengaturan dalam aplikasi.

Checker dengan dua penugasan memakai akun sesuai lokasi:

| Checker | Penugasan pertama | Penugasan kedua |
|---|---|---|
| Ahmad | `ahmad`: Tim 1, wilayah 10 | `ahmad14`: Tim 2, wilayah 14 |
| Anam | `anam`: Tim 1, wilayah 13 | `anam15`: Tim 1, wilayah 15 |
| Lia | `lia`: Tim 1, wilayah 7 | `lia15`: Tim 2, wilayah 15 |

`nila` adalah checker Tim 1 wilayah 9; `nila14` adalah username petugas Nia, Tim 1 wilayah 14, menggantikan `nia`. Nama petugas tetap Nia. Petugas dengan username yang diganti perlu logout dan login menggunakan username baru. Password tetap `1234`. Tidak ada akun baru yang ditambahkan.
