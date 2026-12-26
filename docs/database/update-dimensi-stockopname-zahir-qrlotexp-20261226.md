# Update dimensi snapshot Zahir dari Excel

## Sumber dan cakupan

- Sumber: `C:/Users/bram/Documents/updated_dimensi_barang.xlsx`, `Sheet1!A1:E40011`.
- Kolom sumber: `id`, `p`, `l`, `t`, `dimensi`.
- Berisi 40.010 baris data dengan ID unik. Sheet2 dan Sheet3 kosong.
- Target: MySQL/MariaDB, tabel `stockopname_zahir_qrlotexp`, pencocokan primary key `id`.
- Hanya `p`, `l`, `t`, `dimensi` yang diperbarui, persis sesuai Excel.
- Tidak ada perubahan skema atau data master barang. ID yang sama harus merujuk barang yang sama pada database tujuan; Excel tidak menyediakan kode barang untuk memvalidasi identitas tersebut.

## Cara penggunaan

1. Cadangkan tabel tujuan dan pilih database yang benar. Pastikan tabel menggunakan InnoDB sesuai skema repository.
2. Jalankan seluruh `update-dimensi-stockopname-zahir-qrlotexp-20261226.sql` pada satu koneksi MySQL/MariaDB. Aktifkan stop-on-error pada client dan hindari penulisan bersamaan selama proses.
3. Script menjalankan 40.010 perintah `UPDATE stockopname_zahir_qrlotexp SET p = ..., l = ..., t = ..., dimensi = ... WHERE id = ...;` langsung tanpa temporary table.
4. Seluruh UPDATE dibungkus `START TRANSACTION` dan `COMMIT` otomatis di akhir file.
5. ID yang tidak ditemukan tidak mengubah baris apa pun dan tidak membatalkan UPDATE lainnya. Tidak ada pemeriksaan otomatis kelengkapan ID. Nilai yang sudah sama dapat menghasilkan affected rows nol; jumlah baris berubah bukan jumlah ID ditemukan.
6. Jika muncul error sebelum COMMIT, hentikan proses dan jalankan ROLLBACK pada koneksi yang sama.

## Validasi dan batasan

Semua ID sumber unik, semua nilai ukuran merupakan bilangan bulat nonnegatif dalam rentang INT, dan seluruh `dimensi = p * l * t`. Cakupan tuple SQL awal dibandingkan kembali dengan setiap baris Excel, termasuk urutan kolom dan nilainya. Versi UPDATE langsung diverifikasi terhadap seluruh 40.010 tuple tersebut untuk memastikan ID dan keempat nilai tidak berubah.

Pembuatan file dan validasi isi tidak menjalankan query terhadap database. Jumlah ID yang ditemukan, baris yang berubah, kompatibilitas skema live, dan perilaku trigger belum diuji pada database tujuan.
