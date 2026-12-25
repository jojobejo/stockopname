# Database: Duplikasi Master Opname

Tidak memerlukan perubahan skema atau migrasi database.

## Penghapusan massal

Penghapusan semua duplikasi memakai kriteria sama dan menyisakan ID terkecil untuk setiap kelompok, tanpa mengikuti pilihan radio di UI. Preview membaca seluruh tabel dan menghitung jumlah baris berlebih (`jumlah anggota - 1`) serta jumlah kelompok yang terpengaruh. Snapshot ID/nama/qty/tanggal diperiksa ulang dengan row locking sebelum perubahan dijalankan. Semua potongan penghapusan 500 ID berada di satu transaksi; ketidaksesuaian jumlah/hasil atau kegagalan potongan melakukan rollback keseluruhan. Data yang tidak duplikat dan nilai qty baris tersisa tetap dipertahankan.

Pemindaian dengan FOR UPDATE dapat mengunci banyak baris dan menunda impor/input selama pembersihan. Proteksi rentang mengikuti isolation level InnoDB; pada REPEATABLE READ pemindaian penuh juga melindungi celah indeks selama transaksi. Setelah transaksi selesai, input/import baru tetap dapat membuat duplikasi karena tidak ada UNIQUE constraint tambahan. Tidak ada DDL atau penghapusan master operasional yang dijalankan untuk pemasangan fitur ini.

Sumber adalah `stockopname_master_item`, dengan kelompok `GROUP BY BINARY nama_barang, qty, expired_date HAVING COUNT(*) > 1`. Nilai tanggal kosong/zero date hanya cocok dengan representasi yang sama; tidak disamakan dengan tanggal lain. Nama tidak dinormalisasi atau dipotong. Kode barang/lot/sumber boleh berbeda sesuai kriteria yang diminta, sehingga pengguna perlu meninjau informasi anggota sebelum menghapus.

Penghapusan hanya berdasarkan ID anggota yang diperiksa ulang dalam transaksi. Satu ID pilihan dipertahankan beserta seluruh nilai kolomnya. Tabel harus mendukung transaksi dan kunci baris (InnoDB). Jumlah baris yang dihapus dan jumlah baris tersisa diperiksa sebelum commit; kegagalan validasi melakukan rollback. Tidak ada UNIQUE constraint baru: impor atau input berikutnya masih dapat membuat duplikasi baru dan perlu diperiksa kembali.

Pemeriksaan lokal memastikan tabel sumber kedua instalasi memakai InnoDB. Database instalasi `stockopname_dev` adalah `kiucoid_stockopname`; workspace `stockopname` memakai `kiucoid_karismaerp`. Tidak ditemukan foreign key yang merujuk tabel master pada pemeriksaan information_schema. Modul tidak memindahkan relasi logis, menghapus transaksi opname/pending, atau menghapus file QR. Penghapusan fisik bersifat permanen; backup operasional diperlukan apabila ingin kemampuan pemulihan. Modul menulis ringkasan actor/ID ke `log_message('info', ...)`, yang tersimpan hanya jika konfigurasi logging mengizinkan level info; ini bukan arsip pemulihan atau audit permanen.

Uji menggunakan `CREATE TEMPORARY TABLE ... LIKE stockopname_master_item`, bukan penghapusan data master sebenarnya. Tidak ada pembersihan massal otomatis yang dijalankan saat pemasangan modul. Query pengelompokan membaca seluruh tabel dan tidak menambahkan indeks; ukur kembali bila volume data meningkat. Row locking dapat menunda penulisan lain selama transaksi penghapusan berlangsung.
