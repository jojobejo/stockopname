# Daftar Qty 0, generator QR, dan cetak tercentang

## Tujuan

Card **Total Barang Qty 0** membuka daftar master opname lokal dengan stok buku nol. Admin, Logistik/username `stockopname`, dan petugas berperan STOCKOPNAME dapat menyiapkan label untuk barang yang ditemukan saat opname meskipun referensi LOT Zahir tidak memiliki stok positif. Tambah dan hapus pada halaman ini dibatasi untuk data Qty 0; hak edit, hapus massal, atau impor pada endpoint master admin tetap mengikuti aturan existing.

## Antarmuka dan penggunaan

Halaman `admin/stockopname/master_opname/qty-zero` memakai view khusus `stockopname_qty_zero_qr.php` dan JavaScript `assets/js/stockopname-qty-zero-qr.js`. Card pada Master Barang sekarang dapat diklik oleh akun Stockopname; card juga disediakan pada daftar Master Opname. Halaman QR Manual petugas menyediakan tautan daftar Qty 0.

Daftar menampilkan kode, nama, expired date, lot, qty buku, status QR, dan aksi. Pencarian mencakup kode/nama/tanggal/lot, dengan 20 baris per halaman. Generator per barang dan **Generate QR Tercentang** menggunakan endpoint sama secara berurutan, melaporkan jumlah berhasil/gagal. Hasil per barang tampil di panel pratinjau untuk diunduh atau dibuka pada halaman cetak.

Centang per baris dan centang halaman aktif tersedia. Pilihan bertahan lintas pagination dan pencarian selama halaman tidak dimuat ulang. **List Tercentang** menampilkan seluruh pilihan serta tombol batal centang. Maksimal 200 barang per permintaan. **Pratinjau & Print QR Tercentang** memakai template QR biasa `stockopname_catalog_stock_cards`: A4 portrait, 15 kartu per lembar (3 kolom × 5 baris), margin 5 mm, QR maksimal 48 × 48 mm. **Print Daftar Tercentang** tetap menampilkan tabel beserta QR pada A4 landscape. Kedua view menunggu tombol Print, bukan membuka dialog cetak otomatis.

Panel pratinjau Qty 0 mengikuti QR biasa: nama di atas, gambar QR 190 × 190 px dalam area setinggi 200 px, expired date DD/MM/YYYY di bawah, dan lebar kartu maksimal 96 mm. CSS dipakai bersama oleh katalog biasa dan Qty 0 melalui `assets/css/stockopname-stock-card-preview.css`. Cetak satu barang dan cetak centang sama-sama memakai template katalog standar, sehingga ukuran dan isi kartu tidak berbeda. Tampilan kartu hanya memuat nama barang, QR, dan expired date sesuai acuan; kode/lot tetap tersedia pada tabel.

## Tambah dan hapus item

Tombol **Tambah Data Stok Qty 0** berada tepat di sebelah **Kembali ke Master**. Form meminta kode barang (maksimal 50), nama barang (255), expired date valid (tahun 1000–9999), lot opsional (100; default `0`), dan dimensi/pcs per box opsional (integer 0–2147483647; default 0). Stok buku, qty box, dan qty pcs dipaksa nol pada model. POST yang mencoba mengisi stok nonnol ditolak. Master baru berstatus QR PENDING dan dapat dibuatkan QR setelah disimpan. Duplikasi kode + expired + lot ditolak; penyimpanan memakai transaksi serta advisory lock yang sama dengan QR Manual. Setelah berhasil, daftar mencari kode yang baru disimpan.

Setiap baris mempunyai **Hapus Item** dengan konfirmasi kode/nama/tanggal/lot. Endpoint mengunci baris dan memeriksa ulang qty nol. Item yang dirujuk oleh hasil opname, input manual, request, pending, snapshot Zahir, atau recycle bin ditolak. Hanya master terpilih yang dihapus; hasil hitung dan histori tidak dihapus. File gambar existing tidak dihapus karena mungkin sudah diunduh/dicetak; lookup QR yang merujuk ID terhapus akan gagal. Setelah berhasil, item dikeluarkan dari pilihan cetak, pratinjau item dibersihkan, dan daftar/jumlah dimuat ulang. Endpoint memanggil `log_message` level info dengan ID dan username setelah tambah/hapus sukses, mengikuti konfigurasi logging aplikasi.

## Backend

- GET `/qty-zero/list`: daftar lokal, jumlah total, jumlah hasil, pagination, dan status file QR. Tidak membutuhkan ketersediaan LOT Zahir.
- POST `/qty-zero/create`: token dan peran berizin, validasi form, penambahan satu master stok buku nol.
- POST `/qty-zero/delete`: token dan peran berizin, ID valid, qty tetap nol, pemeriksaan referensi sebelum menghapus satu master.
- POST `/qty-zero/generate-qrcode`: peran berizin, action token sesi, dan ID positif; generator memeriksa ulang qty nol di bawah row lock.
- GET `/qty-zero/print-qrcode/{id}`: pratinjau satu barang Qty 0 yang QR-nya siap.
- POST `/qty-zero/print-selected`: action token, `selected_ids` JSON (1–200 ID valid), `print_mode=cards|list`. Seluruh pilihan dimuat ulang dengan filter Qty 0. Barang hilang/qty berubah atau QR belum siap membatalkan seluruh pratinjau dengan pesan agar tidak ada pilihan hilang diam-diam.
- Guard petugas STOCKOPNAME membuka halaman, daftar, tambah/hapus item, generator, serta cetak Qty 0 yang diperlukan. Endpoint admin master lainnya tetap memakai otorisasi existing.

QR baru memakai `QZ|id|expired_date|fingerprint` dan dipindai melalui lookup/save Input Opname existing. Fingerprint memeriksa konsistensi kode/nama; ini bukan tanda tangan digital. Identitas dari master selalu dibaca ulang. Dimensi mengikuti nilai master; box hanya dapat diisi saat dimensi valid. QR Manual `MQ|...` yang sudah terdaftar dipertahankan oleh generator Qty 0 agar label tercetak tetap berlaku. QR existing dari katalog `MB|...` tetap mengikuti alur katalog; generator Qty 0 membuat label lokal QZ bila belum ada label lokal terdaftar.

## Verifikasi

Lulus: lint PHP file yang diubah, `node --check`, serta:

```powershell
C:\xampp\php\php.exe tests/stockopname_qty_zero_qr_test.php
C:\xampp\php\php.exe tests/stockopname_qty_zero_manage_test.php
C:\xampp\php\php.exe tests/stockopname_qty_zero_qr_http_test.php
C:\xampp\php\php.exe tests/stockopname_qty_zero_print_test.php
C:\xampp\php\php.exe tests/stockopname_manual_qr_input_test.php
node tests/stockopname_qty_zero_selection_test.mjs
C:\xampp\php\php.exe tests/master_opname_status_test.php
C:\xampp\php\php.exe tests/stockopname_zahir_views_test.php
```

Uji database memakai temporary table dan folder gambar sementara; data operasional tidak diubah. Uji HTTP meliputi empat jenis akun, daftar hanya Qty 0, token, ID, dan penolakan permintaan print invalid. Uji JavaScript menjalankan kode produksi memakai DOM double untuk memeriksa centang lintas halaman/pencarian, generate pilihan, list pilihan, serta payload print kartu/daftar. Uji controller/view memastikan pilihan dan urutannya benar, HTML aman, dan QR hilang atau qty berubah membatalkan cetak. QR scan diuji sampai fungsi simpan opname. Pemindaian kamera fisik dan hasil cetak printer belum diuji langsung.

Panduan: [penggunaan](../usage/qty-zero-qr-dan-print-tercentang.md). Dokumentasi database: [database](../database/qty-zero-qr-dan-print-tercentang.md).
