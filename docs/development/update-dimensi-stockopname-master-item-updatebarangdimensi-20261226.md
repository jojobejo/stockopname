# Pembuatan query dimensi dari updatebarangdimensi.xlsx

## Tujuan dan implementasi

Menyediakan query pembaruan `stockopname_master_item.dimensi` berdasarkan `kode_barang` dari Excel baru pengguna. Workbook dibaca tanpa diubah melalui XML dalam XLSX; pembacaan menggunakan akses berbagi karena file sedang dibuka proses lain. Snapshot byte dari data tersimpan digunakan untuk pembacaan dan perhitungan hash yang konsisten.

Header, kode, nilai INT, formula, dan konflik nilai per kode diperiksa. Dari 1.938 baris sumber, 582 pengulangan identik digabung menjadi 1.356 UPDATE langsung. Seluruh UPDATE tersimpan dibaca ulang dan dibandingkan terhadap setiap baris sumber; tidak ada kode atau nilai yang berbeda.

## Artefak dan penggunaan

- Query: `docs/database/update-dimensi-stockopname-master-item-updatebarangdimensi-20261226.sql`.
- Petunjuk penggunaan serta batasan: `docs/database/update-dimensi-stockopname-master-item-updatebarangdimensi-20261226.md`.

Query dan dokumentasi sebelumnya tetap tersedia sebagai artefak sumber yang berbeda. Tidak ada perubahan kode aplikasi, modul baru, atau skema database. Query hanya mengatur dimensi untuk semua baris berkode sama dan tidak merekalkulasi kuantitas. Definisi tabel dapat mengubah updated_at secara otomatis. Tidak ada eksekusi query terhadap database pada pekerjaan ini.
