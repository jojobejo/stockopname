# Update dimensi stockopname_master_item dari Excel

## Sumber dan cakupan

- Sumber: `C:/Users/bram/Documents/updated_dimensi_with_kd.xlsx`, `Sheet1!A1:B1951`.
- Kolom sumber: `kode_barang`, `dimensi`.
- 1.950 baris data, 1.359 kode unik, 591 pengulangan dengan nilai sama, tanpa konflik nilai per kode.
- Target MySQL/MariaDB: `stockopname_master_item`, pencocokan `kode_barang`.
- File SQL: `update-dimensi-stockopname-master-item-20261226.sql` pada folder yang sama.
- Hanya `dimensi` dalam klausa SET. Seluruh baris dengan kode yang cocok diperbarui, termasuk berbagai lot/tanggal kedaluwarsa. Excel tidak menyediakan ID, lot, atau tanggal kedaluwarsa untuk pembatasan lebih rinci.
- Kolom `updated_at` dapat berubah otomatis menurut definisi tabel. Perilaku trigger database tujuan belum diperiksa.
- Tidak ada INSERT, perubahan skema, perubahan kolom kuantitas, atau rekalkulasi hasil opname. Kode yang tidak ditemukan dilewati.

## Cara penggunaan

1. Cadangkan tabel tujuan, pilih database yang benar, dan pastikan engine tabel InnoDB mendukung transaksi.
2. Jalankan seluruh file SQL pada satu koneksi MySQL/MariaDB dengan stop-on-error aktif. Hindari perubahan bersamaan selama proses.
3. File berisi `START TRANSACTION`, 1.359 UPDATE langsung, dan `COMMIT` otomatis di akhir. Jika terjadi error sebelum COMMIT, hentikan proses lalu jalankan `ROLLBACK` pada koneksi yang sama. Jangan lanjutkan ke COMMIT setelah error.
4. Jika ingin meninjau hasil sebelum menyimpan, jalankan sampai sebelum baris COMMIT pada sesi yang tetap terbuka, periksa hasil, lalu pilih COMMIT atau ROLLBACK pada sesi tersebut.
5. Contoh pemeriksaan nilai pada kode pertama:

```sql
SELECT id, kode_barang, dimensi, no_lot, expired_date
FROM stockopname_master_item
WHERE kode_barang IN ('QABAC01', 'QABAC03', 'QABAC04')
ORDER BY kode_barang, id;
```

Nilai dimensi yang diharapkan berturut-turut adalah 10, 20, dan 40. Pencocokan kode mengikuti collation kolom database. Jumlah baris berubah dapat berbeda dari 1.359 karena satu kode bisa memiliki banyak baris, kode bisa tidak ditemukan, atau nilai sudah sama.

## Validasi dan batasan

Seluruh nilai dimensi berupa bilangan bulat dalam rentang 1–1.000, sesuai rentang INT pada skema repository. Kode tidak kosong dan panjang maksimal 50 karakter. Spasi di tengah kode dipertahankan. Setiap kode/nilai dari seluruh 1.950 baris dibandingkan kembali dengan SQL yang telah disimpan; 1.359 UPDATE unik mencakup semua data sumber tanpa tambahan kode.

SHA-256 sumber: `B4E331E7371EC1A5CE5C51ECA6D52BB6EF23BF940386433D3FBE2581127B8562`.

Query belum dijalankan ke database. Validasi ini memastikan isi SQL sesuai Excel; jumlah baris ditemukan/berubah, skema live, serta trigger belum diverifikasi.
