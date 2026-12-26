# Database QR manual master opname

## Skema

Perluasan akses ke user Stockopname hanya mengubah otorisasi dan antarmuka aplikasi. Tidak ada perubahan skema, migrasi role, maupun perubahan isi akun pada database.

Tidak ada tabel atau kolom baru yang khusus diperlukan oleh modul ini. Memakai `stockopname_master_item` beserta kolom QR existing. Endpoint memanggil kesiapan kolom QR melalui mekanisme `ensure_qrcode_columns` yang sudah tersedia; instalasi lama dapat tetap menjalankan ALTER existing bila kolom QR belum lengkap.

## Data yang disimpan

| Kolom | Nilai |
| --- | --- |
| kode_barang | Isian pengguna, teks maksimal 50 karakter |
| nama_barang | Isian pengguna, maksimal 255 karakter |
| expired_date | Tanggal valid YYYY-MM-DD |
| no_lot | `0` otomatis |
| qty, qty_pcs, qty_box | `0` sebagai stok buku awal |
| dimensi | `0` sampai data dimensi tersedia |
| qrcode_value | `MQ\|id\|tanggal\|fingerprint` |
| qrcode_file dan qrcode | `assets/qrcode/stockopname/MQ_<id>.png` |
| qrcode_status | `DONE` setelah file berhasil dibuat |
| qrcode_generated_at, qrcode_updated_at | Waktu penyimpanan |

Pembuatan tidak menulis ke katalog `tb_master_barang_all`, snapshot Zahir, atau hasil hitung opname. Saat petugas menyimpan hasil scan, alur existing menambahkan baris `stockopname_opname` dengan `source_id` master dan `scan_code` QR manual.

## Transaksi dan duplikasi

Pemeriksaan kode + expired date dan penyimpanan berada dalam transaksi. Advisory lock MariaDB/MySQL berbasis nama database menyerialkan permintaan pembuatan QR manual. Lock dilepas dalam `finally`. Duplikasi dari modul lain tetap mengikuti aturan modul tersebut; tidak ditambahkan unique index baru pada data historis.

Request identik menggunakan baris yang sama, termasuk ketika file QR perlu dibuat ulang. Pasangan kode + expired yang sudah ada dengan nama lain, lebih dari satu baris, atau berasal dari master biasa ditolak. Kegagalan generator atau update metadata membatalkan transaksi dan menghapus gambar baru yang sempat dibuat. Tabel master harus mendukung transaksi (InnoDB pada lingkungan pengujian).

Master manual dengan stok buku nol disertakan pada daftar utama melalui penanda `qrcode_value` berawalan `MQ|`. Master tersebut juga memenuhi kategori qty nol existing. Penanda ini tidak mengubah nilai qty buku. Reset/hapus master atau reset metadata QR existing dapat membatalkan QR yang sudah dicetak; verifikasi kembali sebelum melanjutkan kegiatan opname.

Pengujian menggunakan `CREATE TEMPORARY TABLE ... LIKE stockopname_master_item`; tabel hilang setelah koneksi ditutup. Tidak ada migrasi data operasional atau SQL pembaruan massal pada pengembangan ini.
