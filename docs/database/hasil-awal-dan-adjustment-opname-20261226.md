# Database hasil awal dan adjustment opname

## Penamaan dan migrasi

`hasill_opname_awal` dipakai persis dengan dua huruf `l` sesuai permintaan sebagai **tabel pada database aplikasi aktif**, bukan database/server terpisah. `hasil_opname_adj` juga tabel pada database yang sama. Satu tabel tambahan menyimpan identitas batch, audit pembuat/waktu, relasi, dan ringkasan hasil.

SQL: [20261226_hasil_opname.sql](../../database/sql/20261226_hasil_opname.sql).

Jalankan dari root proyek:

```powershell
C:\xampp\php\php.exe scripts/migrate_hasil_opname.php
```

Script memakai konfigurasi `application/config/database.php`, membuat tabel bila belum ada, kemudian memastikan engine InnoDB. Pada lingkungan lokal proyek ini migration telah dijalankan dan ketiga tabel terverifikasi. Di server lain jalankan migration pada database aplikasi server tersebut sebelum modul digunakan.

## Tabel

| Tabel | Isi dan relasi |
| --- | --- |
| `stockopname_hasil_batch` | Satu baris per hasil awal atau import adjustment. `jenis`, `awal_id`, `nama`, `filename`, `created_by`, `created_at`, jumlah sumber, `summary_json`. `awal_id` menunjuk hasil awal pembanding. |
| `hasill_opname_awal` | Baris snapshot per batch dengan `jenis=input/master/pending/buku`. `payload` JSON mempertahankan seluruh kolom sumber. Kolom terstruktur dipakai untuk pencarian dan perbandingan; `buku` adalah hasil perhitungan efektif stok buku + pending saat simpan. |
| `hasil_opname_adj` | Sembilan kolom input Excel, nomor baris asal, dan `batch_id` menuju batch adjustment. |

Semua memakai InnoDB dan utf8mb4_general_ci. Kuantitas BIGINT agar penjumlahan antarbaris tidak mudah melampaui integer sumber. FK menjaga relasi batch; tidak ada cascade delete. Snapshot dan adjustment tidak memiliki endpoint edit/hapus dalam modul ini.

## Konsistensi dan sumber

Sumber snapshot: `stockopname_opname`, `stockopname_master_item`, `stockopname_pending`. Simpan hasil memeriksa ketiga sumber dan tabel hasil mendukung InnoDB, lalu memakai transaksi REPEATABLE READ untuk membekukan ketiga sumber pada satu snapshot baca. Helper kesiapan pending dijalankan sebelum transaksi karena helper lama dapat menambahkan kolom. Stok buku efektif disimpan juga sehingga perubahan aturan pending/master berikutnya tidak mengubah baseline.

Pembuatan batch, detail sumber, baseline buku dan ringkasan merupakan satu transaksi. Import memvalidasi seluruh file sebelum transaksi, lalu batch, detail adjustment dan ringkasan disimpan bersama. Kegagalan penyimpanan menyebabkan rollback. Import tidak memperbarui atau menghapus input opname/master/pending aktif.

Jumlah `jenis=input/master/pending` harus sesuai kolom jumlah pada batch awal. `jenis=buku` adalah data turunan untuk pembanding dan tidak termasuk hitungan jumlah_master. Data adjustment tidak mewarisi baris input awal: setiap batch merepresentasikan seluruh file yang diimport. Ringkasan result tersimpan pada batch dan dibandingkan dengan stok buku awal melalui relasi `awal_id`.

## Verifikasi dan operasional

Migration lokal lulus. Tes database menggunakan fixture yang di-rollback untuk import serta tabel temporary untuk round trip simpan snapshot. Seluruh fixture pengujian dibersihkan; tabel hasil tidak diisi data bisnis oleh tes.

Snapshot menggandakan isi tiga sumber termasuk kolom besar dalam payload. Jumlah batch dan ukuran database perlu dipantau sesuai volume opname; tidak ada kebijakan penghapusan otomatis. Untuk penghapusan manual yang direncanakan kemudian, perhatikan FK dan hapus detail/batch adjustment sebelum baseline awal. Tidak ada perubahan skema pada tabel bisnis aktif yang ditambahkan oleh migration ini.
