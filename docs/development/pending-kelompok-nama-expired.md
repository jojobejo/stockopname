# Pending berdasarkan nama dan expired

> Pembaruan duplikat: hanya baris sumber identik yang diabaikan; qty berbeda tetap masuk. Lihat pending-impor-baris-identik.md. Pengelompokan stok tetap nama + expired.

Aturan aktif menggantikan pengelompokan berdasarkan kode. Pencocokan dan SUM(qty) menggunakan nama ternormalisasi + expired date saja. Kode dan lot adalah informasi. Normalisasi nama mengikuti helper aplikasi (kolasi database, trim, abaikan tanda *).

Dashboard mengagregasi master, pending dan pembanding opname per nama + expired, lalu menambahkan pending sekali. Monitoring, status daftar, ringkasan unmatched, detail Master Opname dan ekspor memakai identitas yang sama. Impor dan simpan manual mencari pasangan master tanpa syarat kode. Duplikat impor adalah faktur + nama + expired; faktur berbeda tetap diterima. Qty box/PCS tetap diabaikan. Fitur hapus semua tetap tersedia.

Validasi: suite stockopname_pending_name_matching_test.php --database dan stockopname_pending_code_group_test.php --database; kode berbeda dijumlah, nama/expired berbeda terpisah, stok dasar 200 + pending 36 = 236 tanpa penggandaan. Fixture di-rollback.
