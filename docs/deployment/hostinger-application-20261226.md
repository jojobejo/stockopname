# Migrasi application ke Hostinger

Status: **selesai diterapkan dan diverifikasi** pada 26 Desember 2026. Pengguna mengonfirmasi penerapan dan menegaskan hanya folder application yang dimigrasikan.

Paket: `application_release_20261226_102948.zip` (906.699 byte; 389 berkas, 8 berubah, 3 baru, 378 identik). Lokasi hosting: `/domains/karismaerp.com/public_html/stockopname/application/application_release_20261226_102948.zip`. Backup lokal: `C:/Users/bram/.codex/artifacts/stockopname-hostinger/20261226_102948/application_before_20261226_102948.zip`. Manifest berada pada direktori lokal yang sama. Semua PHP dalam paket lulus lint.

Unggah melalui ekstensi Chrome terkendala izin file URL; unggah berhasil melalui dialog Open Windows tanpa mengubah izin ekstensi. Setelah persetujuan, arsip sementara tidak terlihat pada pemuatan ulang sehingga paket yang sama diunggah ulang. File Manager kemudian mengonfirmasi **389 item diekstrak** melalui **Ekstrak ke > Di sini, mengganti file yang sudah ada**, di dalam application.

Tujuan yang dikonfirmasi: `/domains/karismaerp.com/public_html/stockopname/application`. Situs aktif terkait: `https://stockopname.karismaerp.com`. Dropdown hPanel menampilkan `kiuaccdev.karismaerp.com`, tetapi breadcrumb dan path File Manager menunjuk direktori stockopname pada domain karismaerp.com. Descriptor lokal tujuan tersimpan di `.hostinger/site.json`.

## Lingkup

Deploy dilakukan sebagai merge berkas application lokal ke direktori yang sama. Seluruh `application/config` dipertahankan dari hosting, kecuali `routes.php` yang memuat route aplikasi terbaru. Ini mempertahankan kredensial database dan konfigurasi server. Cache, log, backup lama, arsip, serta dump tidak diunggah. Berkas hosting yang tidak ada di paket tidak dihapus.

Folder assets, uploads, system, dan database tidak termasuk migrasi ini. Tidak ada SQL yang dijalankan melalui File Manager. Mekanisme kompatibilitas skema pada kode aplikasi yang sudah ada tetap dapat berjalan saat aplikasi dibuka; migrasi application ini tidak melakukan migrasi database terpisah.

## Cadangan dan paket

Cadangan seluruh folder application diunduh melalui menu **Unduh sebagai ZIP**. Paket dibuat dengan:

```powershell
./scripts/prepare_hostinger_application.ps1 -BackupZip 'C:/Users/bram/Downloads/application.zip'
```

Script membuat salinan backup, paket release, dan manifest SHA-256 di `C:/Users/bram/.codex/artifacts/stockopname-hostinger/<timestamp>/`. Berkas PHP yang masuk paket diperiksa dengan PHP lint. Manifest mencatat berkas berubah/baru terhadap backup hosting tanpa menampilkan isi konfigurasi rahasia.

ZIP release berisi isi application langsung (`controllers/`, `models/`, `views/`, dst.), bukan satu lapisan folder application tambahan. Unggah ke direktori application yang akses langsungnya dilindungi `.htaccess`, lalu pilih **Ekstrak ke > Di sini, mengganti file yang sudah ada** setelah tujuan disetujui. Jangan mengekstrak arsip application lama yang sudah ada di server.

## Verifikasi setelah overwrite

Hasil aktual:

- Salinan application setelah deployment diunduh sebagai `application (1).zip` dan disimpan sebagai `application_after.zip` di direktori artefak lokal.
- Seluruh **389 berkas** pada manifest cocok SHA-256 dengan salinan dari hosting; tidak ada berkas hilang/berbeda.
- Seluruh **16 berkas konfigurasi hosting** selain routes cocok dengan backup sebelum deployment, termasuk `database.php`; nilai rahasia tidak dicetak.
- Barang Pending pada situs aktif menampilkan formulir impor, tombol template, pemilihan nama + expired, serta kode/lot informasi tanpa error PHP. API daftar berhasil menampilkan kondisi kosong (0 pending), sesuai situs sebelum deployment.
- Dashboard Monitoring memuat 30 baris pada tiga tabel halaman pertama, dengan ringkasan 1.950 rekonsiliasi, 1.359 per nama, dan 1.950 per expired; tidak ada error PHP yang terlihat.
- Template produksi berhasil terunduh. ZIP XLSX valid dan delapan header cocok persis: `kd_faktur`, `tgl_transksi`, `kode_barang`, `nama barang`, `expired date`, `qty`, `qty_pcs`, `qty_box`.
- Tidak ada impor data uji ke produksi atau eksekusi SQL manual. Folder di luar application tidak dimigrasikan.
- Hasil pemeriksaan tercatat di `C:/Users/bram/.codex/artifacts/stockopname-hostinger/20261226_102948/verification.json`; pemeriksaan dapat diulang dengan `scripts/verify_hostinger_application.ps1`.
- ZIP release sementara tetap berada di dalam application yang dilindungi `.htaccess`. Tidak dilakukan penghapusan permanen pada hosting. Backup lokal sebelum/sesudah tetap disimpan.

Checklist untuk deployment berikutnya:

1. Pastikan controller, model, library Excel pending, routes, dan view terbaru terpasang.
2. Buka Barang Pending pada situs aktif; periksa formulir nama + expired, informasi kode/lot, tombol unduh template, dan status/ringkasan.
3. Unduh template dan periksa delapan header. Jangan mengimpor data uji ke database produksi.
4. Periksa dashboard/monitoring tetap memuat data dan tidak menampilkan error PHP.
5. Hapus ZIP release sementara melalui mekanisme recoverable bila tersedia, atau minta persetujuan sebelum penghapusan permanen. Backup lokal tetap disimpan.

## Pemulihan

Backup menyimpan seluruh application sebelum deployment, termasuk konfigurasi hosting. Bila diperlukan rollback, pulihkan berkas kode dari backup ke tujuan yang sama dan hapus hanya berkas baru yang tercatat di manifest setelah diperiksa. Rollback tidak mengembalikan perubahan database yang terjadi setelah deployment. Backup berisi konfigurasi rahasia; simpan di lokal dan jangan menaruhnya pada direktori web yang dapat diakses publik.
