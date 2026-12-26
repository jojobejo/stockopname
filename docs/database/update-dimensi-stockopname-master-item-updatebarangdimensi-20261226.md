# Update dimensi master item dari updatebarangdimensi.xlsx

## Sumber dan cakupan

- Sumber: `C:/Users/bram/Documents/updatebarangdimensi.xlsx`, `Sheet1!A1:B1939`.
- Kolom: `kode_barang`, `dimensi`; 1.938 baris data, 1.356 kode unik, 582 pengulangan identik. Tidak ada konflik nilai per kode.
- Nilai dimensi berupa bilangan bulat dalam rentang 1–1.000. Kode tidak kosong, maksimal 50 karakter; spasi internal dipertahankan.
- Target: MySQL/MariaDB, `stockopname_master_item`; hanya `dimensi` dalam SET, dicocokkan dengan `kode_barang`.
- Semua baris yang memiliki kode sama diperbarui, termasuk lot dan tanggal kedaluwarsa berbeda. Pencocokan mengikuti collation kolom database.
- Tidak ada INSERT atau perubahan skema. Kode yang tidak ditemukan dilewati. Kuantitas tidak direkalkulasi. `updated_at` dapat berubah otomatis sesuai definisi tabel.
- File baru ini terpisah dari query sebelumnya yang bersumber dari `updated_dimensi_with_kd.xlsx`.

## Cara penggunaan

1. Cadangkan tabel tujuan dan pilih database yang benar. Pastikan engine tabel mendukung transaksi seperti InnoDB.
2. Jalankan `update-dimensi-stockopname-master-item-updatebarangdimensi-20261226.sql` dalam folder ini pada satu koneksi dengan stop-on-error aktif. Hindari penulisan bersamaan selama proses.
3. Script berisi START TRANSACTION, 1.356 UPDATE langsung, dan COMMIT otomatis di akhir. Bila terjadi error sebelum COMMIT, hentikan proses lalu jalankan ROLLBACK pada koneksi yang sama; jangan lanjutkan ke COMMIT.
4. Untuk meninjau hasil sebelum menyimpan, jalankan sampai sebelum COMMIT pada sesi yang tetap terbuka, periksa hasil, lalu pilih COMMIT atau ROLLBACK pada sesi tersebut.
5. Contoh pemeriksaan hasil:

```sql
SELECT id, kode_barang, dimensi, no_lot, expired_date
FROM stockopname_master_item
WHERE kode_barang IN ('QABAC01', 'QABAC03', 'QABAC04')
ORDER BY kode_barang, id;
```

Nilai dimensi yang diharapkan: QABAC01 = 10, QABAC03 = 20, QABAC04 = 40. Jumlah baris berubah dapat berbeda dari jumlah kode karena satu kode dapat memiliki banyak baris, kode tidak ditemukan, atau nilai sudah sama.

## Validasi

SQL tersimpan dibaca ulang; bentuk seluruh UPDATE, keunikan kode, cakupan kode, dan nilai dimensi dibandingkan dengan semua 1.938 baris sumber. Hasil: 1.356 UPDATE unik, tanpa selisih pasangan kode/nilai. Sumber dibaca sebagai snapshot byte dari file yang tersimpan tanpa mengubah workbook; perubahan Excel yang belum disimpan tidak termasuk.

SHA-256 snapshot sumber: `3E1FCCD35F88112D21C84D4002BDF77E61DAD73EA917B5A82012C36C39F03B2B`.

Query belum dijalankan ke database. Skema live, trigger, jumlah kode ditemukan, dan jumlah baris berubah belum diverifikasi.
