# Filter status Barang Pending

Halaman Barang Pending memiliki dropdown Semua Status, Perlu Dipetakan Kembali, dan Masuk Pembanding. Mengubah dropdown memuat ulang daftar dari halaman pertama dan mempertahankan kata pencarian. Pagination, simpan/edit, impor, refresh, dan hapus memuat daftar menggunakan filter terpilih. Status kosong menampilkan semua data.

Endpoint GET admin/stockopname/barang-pending/list menerima status=unmatched atau matched. Nilai tidak dikenal diperlakukan sebagai semua status. Model pending_count dan pending_rows memakai helper apply_pending_status yang sama. EXISTS/NOT EXISTS memeriksa master memakai pending_match_sql (nama ternormalisasi + expired, tanpa kode/lot), sehingga beberapa master pada kelompok sama tidak menggandakan jumlah baris. Hitungan pagination difilter sebelum limit/offset.

Ringkasan atas tetap keseluruhan pending. Ekspor CSV dan Hapus Semua Data Pending tetap mencakup seluruh data. Pesan daftar kosong menyebut tidak ada data sesuai filter.

Validasi: php tests/stockopname_pending_name_matching_test.php --database menguji count/rows, pembagian matched/unmatched, pencarian AND status, pagination, dan status tidak dikenal; fixture di-rollback. node tests/stockopname_pending_form_test.mjs memverifikasi request status, pencarian yang dipertahankan, dan reset halaman. PHP lint lulus untuk model, controller, view.
