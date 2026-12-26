# Impor CSV Zahir langsung

1. Buka card **Impor CSV** pada katalog.
2. Pilih CSV. Nama file dan keterangan **siap diimpor** tampil pada picker.
3. Klik **Impor sekarang**. Tidak ada tahap preview atau konfirmasi tambahan.
4. Tunggu proses selesai. Katalog dan status diperbarui otomatis; hasil impor tampil ringkas dalam modal.

Gunakan ekspor lengkap karena file mengganti katalog aktif. Maksimum5MiB/10000rows. Header terbaru: `kode_barang,nama_barang,expired_date,qty_lot,p,l,t,dimensi`. Isi P/L/T lengkap sebagai bilangan bulat 0 atau lebih; dimensi harus sama dengan P × L × T, atau kosongkan dimensi agar dihitung otomatis. Kosongkan semua ukuran untuk mempertahankan ukuran master lama. CSV empat kolom inti dan tujuh kolom tetap diterima. Hasil opname yang sudah tersimpan tidak dihitung ulang. Jika data baris bermasalah, seluruh impor dibatalkan dan daftar perbaikannya ditampilkan. Panduan: [Impor ukuran Zahir](impor-csv-zahir-dimensi.md).

Jika koneksi terputus, muat ulang status sebelum mengulang. File identik aktif tidak menggandakan data. Pemulihan impor lama tersedia terpisah di halaman admin/stockopname/zahir-csv. UAT browser/progres upload nyata belum dilakukan pada pekerjaan ini.
