# Visualisasi palet 3D pada dashboard stockopname

Tanggal: 17 Desember 2026.

## Tujuan dan perilaku

Membantu admin melihat susunan sejumlah box pada satu palet secara langsung. Panel ditempatkan di bagian paling bawah konten dashboard, setelah kartu ringkasan dan grafik Stockopname Result, pada route yang sudah ada, `admin/stockopname`; tidak diperlukan route baru. Penempatan ini mengikuti penyesuaian permintaan pengguna; akses tetap khusus Admin Stockopname dan Superadmin.

- Nilai awal 30 box; perubahan input langsung menggambar jumlah yang sesuai, tanpa submit atau reload.
- Jumlah valid 1–500 bilangan bulat, dengan pilihan cepat 5, 30, dan 60.
- Susunan 5 kolom × 3 baris (15 box/lapisan); lapisan terakhir dapat terisi sebagian. Contoh 30 = 2 lapisan; 5 = 1 lapisan; 500 = 34 lapisan.
- Rotasi horizontal 360°, rotasi vertikal hingga mendekati kedua kutub, zoom, kontrol keyboard, putar otomatis, dan reset kamera.
- Tampilan responsif untuk desktop dan ponsel; pesan bantuan apabila WebGL 2 gagal atau modul gagal dimuat.
- Angka tidak valid menampilkan pesan dan mempertahankan model terakhir yang valid.
- Nilai berlaku selama halaman terbuka; reload kembali ke 30. Dimensi dan susunan merupakan ilustrasi, bukan perhitungan kapasitas fisik atau kelayakan susunan gudang.

## Akses

`C_Stockopname::index()` mengirim `can_view_pallet_3d` menggunakan `is_superadmin() || is_admin_stockopname()`. View dashboard hanya merender seluruh panel dan pemuat JavaScript jika flag tersebut benar. Pemeriksaan login/akses dashboard tetap mengikuti guard aplikasi.

Sesuai definisi peran yang sudah ada: username `superadmin` atau jobdesk `SUPERADMIN`; jobdesk `ADMIN_STOCKOPNAME` atau username `admin` selain jobdesk `ADMIN_STOCKOPNAME_LOGISTIK`. Normalisasi jobdesk mengikuti controller. `admin1`, admin logistik, inputer, dan supervisor tidak mendapatkan panel hanya karena dapat mengakses dashboard. File JavaScript/CSS merupakan aset publik dan tidak memuat data stok atau konfigurasi rahasia. Partial PHP menolak akses langsung tanpa `BASEPATH`.

## Implementasi

| File | Peran |
| --- | --- |
| `application/controllers/admin/C_Stockopname.php` | Flag akses panel pada action index |
| `application/views/content/admin/stockopname_dashboard.php` | Pemasangan partial dengan gate server |
| `application/views/content/admin/stockopname_pallet_3d.php` | Input, ringkasan, area renderer, pemuat modul dan status gagal |
| `assets/css/stockopname-pallet-3d.css` | Tampilan panel dan penyesuaian ponsel |
| `assets/js/stockopname-pallet-layout.js` | Validasi jumlah dan koordinat box |
| `assets/js/stockopname-pallet-3d.js` | Scene Three.js, tekstur karton, palet kayu, kamera, input dan lifecycle |
| `assets/vendor/three/` | Three.js 0.187.0, OrbitControls, lisensi MIT dan catatan sumber |

Menggunakan Three.js dengan OrbitControls mengikuti [dokumentasi resmi](https://threejs.org/docs/pages/OrbitControls.html). Semua dependency renderer disimpan lokal; tidak ada request CDN saat panel digunakan. Versi dipatok 0.187.0 dan ketiga file library harus diperbarui bersama. Import bare `three` pada OrbitControls disesuaikan ke `./three.module.js`. Tidak memerlukan npm build saat deployment.

Box memakai InstancedMesh dengan kapasitas 500 dan tekstur Canvas yang dibuat lokal, sehingga perubahan jumlah tidak membuat ulang ratusan mesh/material. Ukuran renderer mengikuti kontainer menggunakan ResizeObserver. Kamera menyesuaikan jumlah lapisan dan rasio viewport. Render dilewati saat panel tidak terlihat atau tab tersembunyi; sumber grafis dibersihkan saat meninggalkan halaman. Putar otomatis awalnya mati dan dihentikan jika preferensi reduced motion menjadi aktif.

File modul memakai ekstensi `.js`: Apache XAMPP lokal menyajikan `.mjs` tanpa Content-Type, yang tidak cocok untuk ES module. Aset `.js` berhasil dimuat oleh browser dari Apache lokal.

## Validasi

Lulus:

1. PHP lint untuk controller, dashboard dan partial.
2. `C:/xampp/php/php.exe tests/stockopname_pallet_3d_access_test.php`: action index asli dengan dependency stub, memverifikasi flag akses untuk 11 kombinasi username/jobdesk dan gate partial pada dashboard. Tidak menggunakan database.
3. `node tests/stockopname_pallet_layout_test.mjs`: jumlah, rentang input, posisi unik, batas palet, lapisan penuh/sebagian dan batas 500.
4. `node tests/stockopname_pallet_3d_browser_test.mjs`: Chrome headless dengan WebGL, partial PHP asli, 30 → 5, perubahan gambar canvas, drag, zoom, keyboard, putar otomatis/reset, input invalid, 60/500, viewport ponsel tanpa overflow, reload dan fallback WebGL.
5. Uji browser diulang dengan `$env:PALLET_LIVE_URL='http://localhost/stockopname/'` sehingga modul/CSS/library dimuat dari Apache lokal. Halaman fixture diintersep hanya dalam konteks browser pengujian; tidak menambah endpoint publik atau melewati login aplikasi. Hapus environment variable setelah tes bila tidak diperlukan.
6. Request tanpa sesi ke `http://localhost/stockopname/admin/stockopname` diarahkan ke `Auth` (HTTP 307).

Browser test membutuhkan Playwright dan Chrome; menggunakan dependency Playwright pada runtime Node jika tidak terpasang di proyek. Screenshot dihasilkan pada folder temporary yang dicetak oleh test. Screenshot desktop dan ponsel telah diperiksa.

Batas verifikasi: dashboard penuh dengan sesi login pengguna nyata belum diuji. Uji renderer memakai partial asli secara terisolasi; uji akses menjalankan action index asli dengan session/model/loader stub. Tidak ada perubahan atau pengujian tulis pada database.

Panduan penggunaan: `docs/usage/visualisasi-palet-3d.md`. Catatan database: `docs/database/stockopname-palet-3d-20261217.md`.
