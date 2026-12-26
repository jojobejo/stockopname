# Database import P/L/T/dimensi CSV Zahir

Tanggal: 26 Desember 2026.

**Tidak diperlukan perubahan skema baru.** Database lokal telah memiliki `p`, `l`, `t`, `dimensi` pada `tb_master_barang_all` (INT), serta kolom ukuran nullable pada `stockopname_zahir_qrlotexp`. Pemeriksaan `M_Zahir_snapshot::ready()` memverifikasi keberadaan kolom sebelum impor.

## Penyimpanan

| Tabel | Perubahan saat impor |
| --- | --- |
| tb_master_barang_all | P/L/T/dimensi di-update pada ID existing yang cocok kode; master baru dibuat dengan ukuran CSV |
| stockopname_zahir_qrlotexp | P/L/T/dimensi sumber disimpan per baris; NULL bila tidak disediakan |
| stockopname_zahir_batch | master_changes menyimpan before/after nama dan ukuran; previous_batch_id tetap menunjuk batch sebelumnya |
| stockopname_zahir_active | Diaktifkan hanya setelah seluruh validasi dan penulisan berhasil |
| stockopname_zahir_audit | Audit validasi, commit, dan pemulihan memakai mekanisme yang sudah ada |

Jika ukuran tidak disediakan, master existing tidak diubah ukurannya. Master baru memakai 0. Jika ukuran diisi nol eksplisit, nol disimpan sebagai pembaruan. Nilai dimensi wajib produk P/L/T dalam rentang 0–2147483647. Seluruh kode/expired yang berbagi satu kode master harus memberikan ukuran yang konsisten.

Tidak ada UPDATE langsung ke hasil opname, pending, approval, atau stok fisik, dan tidak ada penulisan balik ke sumber Zahir. Impor ukuran tidak merekalkulasi riwayat kuantitas. `stockopname_master_item.dimensi` historis tidak ditulis ulang oleh importer snapshot; katalog membaca ukuran master lokal yang baru melalui pembaca referensi.

## Transaksi dan pemulihan

Lock master, fingerprint preview, update/create master, insert snapshot, aktivasi batch, dan audit tetap berada dalam mekanisme transaksi yang sama. Kegagalan insert snapshot me-rollback ukuran master sekaligus aktivasi batch. Pemulihan batch mengembalikan ukuran existing berdasarkan master_changes hanya bila ukuran saat ini masih sama dengan nilai after yang tercatat. Master baru dan ID tidak dihapus oleh pemulihan.

File identik aktif tetap no-op. Tidak ada migrasi massal ukuran dari snapshot lama; ukuran yang dahulu dibuang tidak dapat direkonstruksi secara otomatis dari batch tersebut. Unggah CSV baru dengan delapan kolom untuk mengisi ukuran.

Jika instalasi belum memiliki kolom snapshot yang disebut di atas, siapkan skema/upgrade snapshot yang sudah ada (`database/sql/stockopname_zahir_snapshot.sql` untuk instalasi baru atau `stockopname_zahir_csv_upgrade.sql` untuk legacy) sesuai panduan instalasi, setelah memeriksa kondisi database. Tidak menjalankan ulang CREATE TABLE pada instalasi yang sudah tersedia.

Verifikasi penyimpanan dilakukan pada database uji acak terisolasi oleh `tests/stockopname_zahir_dimensions_test.php --database`. Skema database aplikasi lokal hanya dibaca melalui pemeriksaan kesehatan. Tidak ada SQL migrasi atau impor bisnis ke production yang dieksekusi pada pekerjaan ini.
