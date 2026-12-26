# Pembuatan query update dimensi master item

## Tujuan

Menyediakan query pemeliharaan `stockopname_master_item.dimensi` berdasarkan pasangan `kode_barang` dan `dimensi` dari Excel pengguna.

## Implementasi

Workbook dibaca tanpa dimodifikasi melalui XML pada arsip XLSX. Header Sheet1 diverifikasi, kemudian seluruh pasangan kode/nilai divalidasi. Dari 1.950 baris, 591 pengulangan identik digabung sehingga menghasilkan 1.359 UPDATE langsung berdasarkan `kode_barang`. Tidak ditemukan kode dengan nilai dimensi yang bertentangan. Kolom SET dibatasi pada `dimensi`; pencocokan kode berlaku pada semua lot dan tanggal kedaluwarsa yang sesuai.

Artefak SQL serta petunjuk eksekusi disimpan terpisah di `docs/database/update-dimensi-stockopname-master-item-20261226.sql` dan `docs/database/update-dimensi-stockopname-master-item-20261226.md`.

## Verifikasi

SQL yang disimpan dibaca ulang dan setiap UPDATE diperiksa bentuknya, keunikan kode, serta kesesuaian nilai terhadap seluruh baris sumber. Hasil: 1.950 pasangan sumber terwakili, 1.359 kode SQL unik, tanpa selisih nilai atau kode. Tidak ada query yang dieksekusi terhadap database.

## Dampak aplikasi dan database

Tidak ada perubahan kode aplikasi, modul baru, atau skema database. Query tidak merekalkulasi kuantitas opname. `updated_at` dapat diperbarui otomatis oleh definisi tabel. Panduan penggunaan dan batasan operasional tersedia pada dokumentasi database tersebut.
