# Database: perhitungan ulang Qty saat dimensi diubah

Tanggal: 16 Desember 2026.

## Skema dan cakupan penulisan

Tidak ada skema baru atau migrasi khusus fitur ini. Menggunakan kolom dan tabel yang sudah tersedia. Mekanisme persiapan dimensi dan tabel audit lama tetap digunakan oleh aplikasi bila instalasi belum memilikinya.

Seluruh penulisan dibatasi `kode_barang` yang dikirim ke endpoint `admin/stockopname/detail_input_opname/update_dimensi`:

| Tabel | Perubahan |
| --- | --- |
| `stockopname_master_item` | `dimensi` diperbarui; saldo `qty` buku tetap |
| `stockopname_opname` | `qty = COALESCE(qty_box, 0) × dimensi baru + COALESCE(qty_pcs, 0)` |
| `stockopname_master_manual_item` | `dimensi` dan `qty` diperbarui dengan rumus yang sama |
| `stockopname_manual_input` | `qty` diperbarui dengan rumus yang sama |
| `stockopname_opname_log` | Audit `UPDATE_DIMENSI` untuk setiap Qty hasil opname yang berubah |

Tabel manual yang tidak tersedia dilewati tanpa dibuat oleh perhitungan ulang. Qty Box/PCS, identitas barang, tanggal, lot, tim, dan wilayah tidak diubah. Snapshot audit lama dan recycle bin tidak ditulis ulang.

## Transaksi dan batas data

Baris master dan baris jumlah terkait dikunci dengan `SELECT ... FOR UPDATE`. Hasil Qty divalidasi dalam rentang 0 sampai 2147483647 sebelum master dan tabel jumlah diperbarui. Penulisan master, hasil input, request/manual, dan audit dijalankan dalam satu transaksi. Gunakan tabel InnoDB agar rollback dan penguncian berfungsi.

Pengujian integrasi memverifikasi tabel lokal memakai InnoDB dan seluruh fixture di-rollback. Tidak ada koreksi massal atau perubahan data operasional dilakukan saat pengembangan. Panduan aplikasi terdapat di `docs/development/perubahan-dimensi-rekalkulasi-qty-20261216.md`.
