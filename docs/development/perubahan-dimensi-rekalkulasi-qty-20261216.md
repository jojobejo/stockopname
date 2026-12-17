# Perubahan dimensi dan perhitungan ulang Qty

Tanggal: 16 Desember 2026.

## Perilaku aplikasi

Penyimpanan Edit Data Barang pada detail input opname memperbarui dimensi master dan menghitung ulang Qty yang sudah diinput untuk kode barang tersebut. Rumus: `Qty = Qty Box × Dimensi baru + Qty PCS`.

Perhitungan mencakup hasil opname kedua tim di seluruh wilayah dan expired date untuk kode yang sama, antrean request/master manual, serta salinan input manual. Qty Box dan Qty PCS tetap mengikuti input awal. Contoh: 2 box dan 3 pcs dengan dimensi 12 menghasilkan 27; setelah dimensi menjadi 24, Qty menjadi 51. Input hanya pcs tetap memiliki Qty yang sama. Dimensi nol menghasilkan Qty sebesar Qty PCS.

Master dan Qty diperbarui dalam satu transaksi dengan penguncian baris. Kode tidak ditemukan dan perhitungan yang melampaui batas integer ditolak sebelum penulisan. Setiap Qty hasil opname yang berubah dicatat melalui audit `UPDATE_DIMENSI`, dengan aktor, Qty sebelum/sesudah, dan dimensi baru pada deskripsi.

Saldo buku master, snapshot audit lama, dan recycle bin tetap menjadi data historis. Perubahan pada kode lain tidak dilakukan. Rincian tabel: `docs/database/perubahan-dimensi-rekalkulasi-qty-20261216.md`.

## Penggunaan

1. Buka halaman detail input opname barang yang akan diperbarui.
2. Klik kartu Kode Barang untuk membuka Edit Data Barang.
3. Isi Dimensi baru, lalu klik Simpan.
4. Setelah berhasil, data detail dimuat ulang dan kolom Qty hasil input menampilkan hasil perhitungan dimensi baru. Log Perubahan Input Opname menampilkan audit perubahan Qty.

Perubahan berlaku saat dimensi disimpan melalui halaman ini. Perubahan dimensi langsung lewat SQL atau modul lain tidak menjalankan perhitungan ulang ini.

## Verifikasi

`C:\xampp\php\php.exe tests/stockopname_dimensi_recalculation_test.php` lulus menggunakan controller, model, dan database lokal terkonfigurasi. Mencakup dua tim/wilayah, dua expired date, kode lain yang tidak berubah, input pcs saja, dimensi 24/6/0, penyimpanan ulang dimensi identik, audit aktor dan Qty sebelum/sesudah, penolakan overflow, serta kode yang tidak ditemukan. Semua fixture dan perubahan uji di-rollback; tidak ada DDL dalam pengujian.

Pengujian browser belum dilakukan.
