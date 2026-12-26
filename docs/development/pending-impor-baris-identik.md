# Perbaikan impor pending: hanya baris identik

Aturan aktif: identitas baris impor adalah faktur, tanggal transaksi, kode barang, nama sumber, expired date, dan qty. Lot disertakan jika tersedia (Excel tanpa lot memakai -). Nomor baris dan audit tidak membedakan identitas. Tanggal dinormalisasi parser; teks sesudah trim dibandingkan persis dengan BINARY pada database, tanpa mengabaikan kapitalisasi atau tanda *. qty_pcs/qty_box tetap diabaikan sesuai aturan qty tunggal.

Qty berbeda tetap masuk meskipun faktur, nama dan expired sama. Duplikat persis dalam file atau database dilewati. Upload ulang file yang sama tidak menambah qty. Pengelompokan stok tetap nama ternormalisasi + expired saja, terpisah dari identitas transaksi impor; kode tidak membatasi tambahan saldo. Parser menerima enam kolom utama atau delapan kolom template lama.

Validasi file pengguna template-pending-opname (3).xlsx: 287 baris diproses. Spontan 400 SL 12 X 1 ltr terdiri atas 9 baris, total 4968 (2040, 624, 2136, 168 per expired). Test stockopname_pending_exact_rows_test.php --database path.xlsx memakai tabel sementara; mensimulasikan empat baris lama total 984 lalu memasukkan lima baris yang kurang, menguji ulang tanpa penggandaan, variasi field, dan tambahan ke saldo kelompok. Suite pencocokan nama tetap lulus. Data bisnis tidak diimpor saat pengujian.
