# Tambah checker dan tampilan konfigurasi wilayah

Tanggal: 16 Desember 2026.

## Tujuan dan alur

Superadmin dapat membuat akun checker langsung dari **Konfigurasi Wilayah**, tanpa berpindah ke User Management. Tombol **Tambah checker** membuka tab Checker dan formulir berisi nama, username, Tim 1/2, dan wilayah. Password awal tetap `1234`; server menyimpannya sebagai hash. Akun mendapat jobdesk `STOCKOPNAME`, akses numerik 2, departemen LOGISTIK, dan status aktif.

Username dinormalisasi ke huruf kecil dan dipangkas spasi pada server, lalu divalidasi 2–50 karakter huruf ASCII kecil, angka, atau garis bawah; karakter pertama harus huruf/angka. Nama wajib diisi, maksimal 100 karakter. Username diperiksa pada `tb_karyawan` dan `tb_users` jika tersedia. Tim wajib 1/2 dan wilayah harus ada pada master. Jika validasi gagal, isian tetap tersedia untuk dikoreksi. Pengiriman field password/role tambahan tidak mengubah nilai yang ditetapkan server.

## Tampilan dan interaksi

- Header dan ringkasan jumlah lokasi, checker, serta supervisor.
- Tab **Lokasi**, **Checker**, dan **Supervisor**, dengan hash URL agar tautan langsung dan redirect tetap membuka bagian yang sesuai.
- Form tambah checker dalam panel buka/tutup, preview username dan progres empat isian wajib.
- Pencarian lokasi, checker, dan supervisor. Checker memiliki filter tim dan pemuatan bertahap 12 baris per klik **Tampilkan lebih banyak**.
- Tombol simpan penugasan/cakupan aktif hanya ketika ada perubahan; indikator menampilkan perubahan belum disimpan. Submit mengubah tombol ke **Menyimpan…** untuk mengurangi pengiriman berulang.
- Layout responsif melalui CSS lokal; form serta semua bagian tetap tersedia tanpa JavaScript. Pada mode tanpa JavaScript, username tetap harus memenuhi pola huruf kecil di browser, sementara normalisasi server berlaku untuk request yang dikirim langsung.
- Token session dan dukungan CSRF global tetap digunakan. Seluruh endpoint tetap khusus superadmin.

## File

Controller/model `C_Wilayah` dan `M_Wilayah` menyediakan POST `/master/wilayah/checker/create`. View utama memuat partial `create_checker.php`, stylesheet `assets/css/wilayah-admin.css`, dan script `assets/js/wilayah-admin.js`. Asset diberi versi berdasarkan waktu modifikasi agar perubahan tidak tertahan cache browser.

Penyimpanan database dijelaskan terpisah di `docs/database/tambah-checker-20261216.md`.

## Validasi

- `tests/checker_configuration_test.php`: tambah melalui controller/model/database; username huruf kecil, hash 1234, role/status tetap, tim/wilayah benar, kelayakan login, duplikat berbeda kapital, input invalid dan preservasi draft. Semua akun uji di-rollback.
- `tests/wilayah_http_test.php`: render form/tab dan pembatasan endpoint tambah untuk checker, metode GET, serta token invalid.
- Pemeriksaan sintaks PHP dan `node --check assets/js/wilayah-admin.js` lulus.
- Browser Chrome lokal: tampilan desktop diperiksa, tombol tambah membuka tab/form, username uppercase berubah menjadi lowercase, progres 4/4, pencarian dewi menghasilkan satu akun, dan tombol simpan aktif/nonaktif saat tim diubah/dikembalikan. Input preview dibersihkan tanpa submit.

Tidak ada akun operasional baru dibuat sebagai bagian pemasangan fitur. Pengujian viewport perangkat khusus belum dilakukan.
