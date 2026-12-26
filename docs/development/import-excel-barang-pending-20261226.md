# Import Excel Barang Pending

> Pembaruan: pending kini hanya menggunakan qty langsung. Kolom qty_pcs/qty_box Excel diabaikan; penyimpanan baru menggunakan nol pada kolom legacy. Ketentuan konversi dimensi di bawah adalah riwayat sebelumnya. Lihat pending-qty-tunggal.md.

Tanggal: 26 Desember 2026.

## Tujuan dan perilaku

Halaman `admin/stockopname/barang-pending` menyediakan formulir Import Excel dan tombol Unduh Template Excel untuk mempercepat input pending opname. Template XLSX kosong memiliki tepat delapan header berurutan: `kd_faktur`, `tgl_transksi`, `kode_barang`, `nama barang`, `expired date`, `qty`, `qty_pcs`, `qty_box`. Seluruh kolom template berformat teks untuk menjaga nol awal kode dan faktur.

Endpoint baru:

- GET `admin/stockopname/barang-pending/template`: unduh XLSX.
- POST `admin/stockopname/barang-pending/import`: unggah multipart field `file`, hasil JSON mengikuti pola controller (`status`, `message`, `data`).

Keduanya mengikuti guard akses admin stockopname yang sudah ada. File dibatasi `.xlsx`, 5 MB, 5.000 baris data, dan 32 MB total isi ZIP. Hanya sheet pertama dibaca. XLS lama tidak didukung; simpan ulang sebagai XLSX.

## Implementasi

- `application/libraries/Stockopname_pending_excel.php`: baca OOXML memakai ZipArchive/SimpleXML yang tersedia di server; mendukung inline string, shared string, tanggal serial Excel (1900/1904), serta tanggal teks `YYYY-MM-DD` dan `DD/MM/YYYY`. Formula, XML tidak valid, header salah, kolom tambahan berisi nilai, tanggal tidak valid, kuantitas negatif/pecahan/overflow, ditolak; duplikat file diteruskan ke model untuk dilewati. Kesalahan data menyebut nomor baris. Sel kosong setelah kolom H diabaikan.
- `Stockopname_qty_zero_excel`: writer yang sudah ada mendapat opsi nama sheet dan format kolom teks; nilai default tetap mengikuti ekspor Qty 0. Rentang filter menyesuaikan jumlah kolom.
- Controller memvalidasi unggahan dan mengembalikan pesan parser sebelum memanggil model.
- Model memeriksa semua data sebelum insert batch di dalam transaksi. Pencocokan master berdasarkan **nama barang ternormalisasi + expired date**, tanpa syarat kode/lot. Nama dan kode sumber dipertahankan. Template tidak menyediakan lot, sehingga lot impor diisi `-`; lot manual disimpan sesuai input. Data tanpa pasangan nama + expired dilaporkan sebagai perlu pemetaan admin.
- Kuantitas harus bilangan bulat dalam rentang INT, qty positif, minimal salah satu qty_pcs/qty_box positif. Bila cocok dengan master dan ada box, qty harus sama dengan `qty_pcs + qty_box × dimensi`; dimensi harus tersedia. Tanpa box, qty harus sama dengan qty_pcs.
- Duplikat faktur + nama barang ternormalisasi + expired, baik dalam file maupun data tersimpan, diabaikan; faktur berbeda tetap diimpor. Model memakai kolasi database untuk memeriksa identitas nama dalam file. Impor menambah data, tidak memperbarui data lama; belum ditambah unique constraint untuk unggahan bersamaan.
- Pilihan input manual dikelompokkan berdasarkan nama + expired. Kode dan lot adalah input informasi, tidak dipakai untuk menentukan pasangan atau kuantitas. Dimensi kelompok yang berbeda-beda membuat konversi box ditolak; gunakan PCS sampai dimensi seragam.
- Status daftar, unmatched ringkasan, total pending Master Opname (query langsung dan pengayaan halaman), detail input, serta pembersihan marker legacy mengikuti normalisasi nama dan tanggal yang sama dengan dashboard. Nama dinormalisasi dengan trim dan penghapusan `*`, menggunakan kolasi `utf8mb4_general_ci`; spasi di tengah nama tidak otomatis digabung.
- Dashboard/monitoring mengagregasi seluruh kode dan lot pada nama + expired yang sama; pending ditambahkan sekali ke agregat master. Kolom pending pada setiap baris detail Master Opname menampilkan total kelompok yang sama sehingga tidak boleh dijumlah ulang lintas lot.
- Sinkronisasi pending memakai mekanisme model yang sudah ada. Tabel dan statistik dimuat ulang setelah impor berhasil; pesan hasil tetap terlihat di halaman.

## Verifikasi

- `C:\xampp\php\php.exe tests/stockopname_pending_name_matching_test.php --database`: mencakup suite parser/impor dan integrasi pencocokan nama; kode/lot berbeda tetap cocok, nama/expired berbeda tetap tidak cocok, duplikasi berdasarkan nama, input manual mempertahankan informasi, konsistensi ringkasan/status/detail/Master Opname/dashboard/monitoring, serta dimensi tidak seragam. Seluruh fixture di-rollback tanpa DDL.
- `C:\xampp\php\php.exe tests/stockopname_concept_test.php`: fixture SQL read-only memverifikasi agregasi nama + expired, pemilihan tim yang cocok, dan marker pending legacy tanpa hitung ganda.
- `C:\xampp\php\php.exe tests/stockopname_read_smoke.php`: query database aktif dan kesesuaian status pending/ringkasan.
- `node tests/stockopname_pending_form_test.mjs`: menjalankan JavaScript view sebenarnya dengan DOM double untuk memastikan pemilihan nama/expired, kalkulasi qty, kode/lot sumber saat edit, dan pembaruan peringatan ringkasan.
- `C:\xampp\php\php.exe tests/stockopname_pending_import_http_test.php`: lulus render halaman, akses admin/checker/tanpa login, unduh XLSX, header/format teks, serta penolakan unggahan kosong, template tanpa data, dan ekstensi salah melalui Apache lokal. Pengujian HTTP tidak memasukkan data bisnis.
- PHP lint pada file PHP yang berubah dan `git diff --check`.

Panduan penggunaan: `docs/usage/import-excel-barang-pending.md`. Pemetaan dan kompatibilitas database: `docs/database/import-excel-barang-pending-20261226.md`.
