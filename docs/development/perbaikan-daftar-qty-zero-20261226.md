# Perbaikan daftar Qty 0 kosong

## Temuan dan tindakan

Pemeriksaan situs produksi 26 Desember 2026: total Qty 0 menunjukkan 2 tetapi tabel kosong. Endpoint `admin/stockopname/master_opname/qty-zero/list` mengembalikan status sukses dengan dua baris (ID 1939 dan 1940). File `assets/js/stockopname-qty-zero-qr.js?v=3` mengembalikan 404 dan file JavaScript tersebut belum ada di folder hosting `assets/js`.

File JavaScript lokal diunggah melalui Hostinger File Manager ke `/domains/karismaerp.com/public_html/stockopname/assets/js`. URL versi lama masih mengembalikan 404 setelah unggah, sedangkan versi baru berhasil menampilkan skrip. Referensi view `application/views/content/admin/stockopname_qty_zero_qr.php` diperbarui menjadi `?v=20261226` pada hosting dan workspace untuk menghindari respons lama yang tersimpan dalam cache.

## Verifikasi

- `node --check assets/js/stockopname-qty-zero-qr.js` lulus.
- `node tests/stockopname_qty_zero_selection_test.mjs` lulus.
- Browser Chrome produksi menampilkan kedua baris QPOLY43, tanggal expired 01/01/1000 dan 26/12/2026, serta `Halaman 1 / 1 · 2 hasil`.
- Tombol Lihat QR membuka pratinjau barang.
- Tidak dilakukan tambah, hapus, generate ulang QR, atau cetak data operasional.

## Penggunaan

Buka halaman **Barang Qty 0 · QR & Cetak**, kemudian muat ulang halaman. Pastikan dua baris muncul. Gunakan **Lihat QR** pada baris yang diinginkan. Bila tab lama masih kosong, lakukan `Ctrl+Shift+R`. Saat deployment modul ini, sertakan file JavaScript di folder `assets/js`, bukan hanya folder `application`.

Catatan database terpisah: [dampak database](../database/perbaikan-daftar-qty-zero-20261226.md).
