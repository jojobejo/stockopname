# Tampilan expired date pada detail input opname

Tanggal: 16 Desember 2026.

## Perubahan aplikasi

Halaman `admin/stockopname/detail_input_opname?nama_barang=...` menampilkan tanggal kedaluwarsa tanpa awalan nomor lot dan pemisah `/` pada tabel Stock Buku, Request Master Item, Data Hasil Input Opname, dan Recycle Bin Input Opname. Pilihan expired date pada modal tambah input juga menampilkan tanggal dan dimensi tanpa nomor lot.

Identitas lot internal untuk pencocokan stok, filter, dan aksi data tetap dipertahankan. Konfirmasi penghapusan stok tetap menyebut lot untuk mengidentifikasi data yang akan dihapus.

## Penggunaan

Buka detail input opname dari barang yang dipilih. Baca tanggal pada kolom **Expired Date**; nomor lot tidak lagi ditampilkan di kolom tersebut. Alur pilih tanggal, input qty, dan edit tetap sama.

## Database

Tidak ada perubahan skema, migrasi, atau isi database. Perubahan hanya pada view aplikasi.

## Verifikasi

PHP lint pada view dan `git diff --check` lulus. Empat sel tanggal dan formatter pilihan modal diperiksa melalui perubahan kode. Verifikasi tampilan melalui browser belum dilakukan.
