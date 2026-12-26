# QR manual master opname

## Tujuan dan alur

Admin dapat mendaftarkan barang melalui tiga isian (kode barang, nama barang, expired date) pada `admin/stockopname/master_opname`, kemudian mengunduh atau mencetak QR untuk Input Opname. Barang tidak harus tersedia pada katalog lokal atau LOT Zahir. Stok buku awal 0; stok fisik tetap diisi oleh petugas ketika scan.

Tombol **QR Manual** membuka form, POST `admin/stockopname/master_opname/manual-qr` membuat master dan gambar QR, lalu menampilkan hasil. Daftar utama menyertakan master QR manual meskipun stok bukunya nol. Status **QR manual siap** membedakannya dari barang yang diverifikasi terhadap katalog/Zahir. Tombol **Cetak** pada baris membuka kartu stock yang sudah tersedia.

## Implementasi aplikasi

- Route baru mengarah ke `C_Stockopname::ajax_create_manual_qr`.
- Pembuatan membutuhkan login, akses Superadmin/Admin Stockopname/Logistik atau peran STOCKOPNAME, metode POST, dan action token sesi. Akun username `stockopname` dikenali sebagai Logistik oleh aturan aplikasi existing.
- Form dan JavaScript dipisahkan ke partial `stockopname_manual_qr_form.php` agar dapat dipakai pada halaman katalog Logistik dan halaman khusus petugas input. Peran STOCKOPNAME membuka halaman QR Manual pada route master yang sama, tanpa membuka daftar atau hak edit/hapus master admin. Halaman Input Opname menyediakan pintasan QR Manual. User tambahan hanya dapat mencetak QR dengan identitas manual yang valid.
- Kode maksimal 50 karakter, nama maksimal 255 karakter, tanggal harus valid. Kode dipertahankan sebagai teks agar nol awal terjaga.
- Model `create_manual_qr_master` memeriksa duplikasi kode + expired date. Pengiriman ulang identik memakai master dan QR yang sama. Nama berbeda atau master biasa pada pasangan yang sudah ada ditolak untuk diperiksa admin.
- Gambar dibuat oleh generator QR yang sudah tersedia. Penyimpanan master dan metadata menggunakan transaksi; kegagalan generator membatalkan master baru dan membersihkan file yang baru dibuat.
- QR berformat `MQ|id|YYYY-MM-DD|fingerprint`. Fingerprint adalah 16 karakter awal SHA-256 dari kode, newline, nama; ini pemeriksaan konsistensi identitas, bukan autentikasi atau tanda tangan digital.
- Lookup dan simpan Input Opname memuat ulang master berdasarkan QR tersimpan. QR dengan ID, tanggal, atau identitas berubah ditolak. Hasil scan memakai `stockopname_opname.source_id` master dan `input_source=scan_qrcode` seperti alur scan sebelumnya.
- Dimensi awal 0. Box ditolak bila dimensi belum valid. Nilai dimensi tidak diasumsikan 1 dan stok buku tidak diasumsikan sama dengan hasil hitung.
- Nama barang pada daftar ditampilkan sebagai teks untuk mencegah markup dari input menjadi HTML.

## Verifikasi

Lulus pada lingkungan lokal:

```powershell
C:\xampp\php\php.exe -l application/config/routes.php
C:\xampp\php\php.exe -l application/controllers/admin/C_Stockopname.php
C:\xampp\php\php.exe -l application/models/admin/M_Stockopname.php
C:\xampp\php\php.exe -l application/views/content/admin/stockopname_master_barang.php
C:\xampp\php\php.exe tests/stockopname_manual_qr_database_test.php
C:\xampp\php\php.exe tests/stockopname_manual_qr_input_test.php
C:\xampp\php\php.exe tests/stockopname_manual_qr_http_test.php
C:\xampp\php\php.exe tests/master_opname_status_test.php
C:\xampp\php\php.exe tests/stockopname_qty_zero_input_test.php
C:\xampp\php\php.exe tests/stockopname_qr_test.php
```

Uji database memakai temporary table pada koneksi terpisah dan folder gambar sementara. Uji HTTP memeriksa rendering, hak akses, metode request, token, dan input tidak valid tanpa memasukkan data operasional. Uji controller memastikan QR manual dapat masuk ke fungsi simpan opname dan menolak box tanpa dimensi. Pengujian ini belum mencakup pemindaian kamera perangkat fisik.

Perluasan akses Stockopname diuji melalui HTTP dengan sesi petugas STOCKOPNAME dan username `stockopname` berperan Logistik: form dan token tampil, request mencapai validasi, token tetap wajib, sedangkan update master dan cetak QR nonmanual tetap ditolak. Supervisor tetap ditolak membuat QR. Regresi lookup/simpan opname QR manual juga lulus setelah perubahan akses.

JavaScript blok halaman yang memuat form manual berhasil dikompilasi dari HTML hasil render. Pemeriksaan seluruh HTML menemukan kesalahan sintaks yang sudah ada pada blok footer umum (blok dimulai dengan inisialisasi `#tb_schedule`); blok tersebut tidak diubah dalam pengembangan modul ini.

Dokumentasi database: [qr-manual-master-opname.md](../database/qr-manual-master-opname.md). Panduan pengguna: [qr-manual-master-opname.md](../usage/qr-manual-master-opname.md).
