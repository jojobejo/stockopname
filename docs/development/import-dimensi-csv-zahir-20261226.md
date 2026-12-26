# Import P/L/T/dimensi CSV referensi Zahir

Tanggal: 26 Desember 2026. Halaman asal: `admin/stockopname/master_opname`, tab katalog, card **Referensi Zahir / Impor CSV**. Endpoint tetap `admin/stockopname/zahir-csv` (`C_Stockopname::zahir_snapshot`).

## Perubahan

Sebelumnya validator menerima header tujuh kolom tetapi membuang P/L/T, master baru selalu berdimensi 0, dan master existing hanya disinkronkan namanya. Sekarang CSV delapan kolom menerima `p,l,t,dimensi`, sedangkan format tujuh/empat kolom tetap tersedia.

- `Zahir_snapshot_validator`: mempertahankan ukuran sumber; memvalidasi bilangan bulat nonnegatif dalam domain INT; P/L/T harus lengkap atau semuanya kosong. Dimensi kosong dihitung dari produk, dimensi eksplisit wajib sama dengan produk. Perkalian diperiksa sebelum overflow. Konflik ukuran antar expired pada kode yang sama membatalkan file.
- `M_Zahir_snapshot::preview`: kandidat master membawa ukuran yang diisi, menghitung before/after, dan mempertahankan ukuran lengkap walaupun baris expired terakhir kosong. Fingerprint tetap menahan commit jika master berubah setelah preview.
- `commitSnapshot`: memperbarui P/L/T/dimensi master existing dan membuat master baru dengan nilai CSV. Default nol tidak lagi menimpa nilai yang diimpor. Ukuran sumber disimpan juga pada snapshot; kosong direkam NULL untuk provenance. Seluruh perubahan berada dalam transaksi yang sama dengan aktivasi batch.
- Audit `master_changes` mencatat keempat ukuran. Pemulihan generik yang sudah ada mengembalikan before value dan menahan pemulihan bila nilai after sudah diedit.
- `Zahir_lot_catalog` tetap memakai ukuran runtime dari master lokal melalui `sourceRows`, sehingga edit master setelah impor tetap berlaku. Kolom ukuran snapshot digunakan untuk audit sumber, bukan memaksa ukuran historis pada runtime.
- Formulir impor menjelaskan format delapan kolom serta aturan produk/kosong. Ringkasan sukses menyebut master diperbarui (nama/ukuran).
- Idempotensi file identik aktif dipertahankan. Pengguna file lama yang dahulu mengabaikan ukuran perlu mengirim ekspor delapan kolom baru; tidak dilakukan replay diam-diam terhadap batch lama.

Panduan dan contoh: `docs/usage/impor-csv-zahir-dimensi.md`, `docs/contracts/zahir-csv-v1.md`, dan `docs/contracts/zahir-csv-v1.example.csv`. Dokumentasi database terpisah: `docs/database/import-dimensi-csv-zahir-20261226.md`.

## Verifikasi

- `C:\xampp\php\php.exe tests/stockopname_zahir_dimensions_test.php --database`: lulus validator 4/7/8 kolom, ukuran kosong/nol, produk, batas INT, konflik antar expired, preview tanpa penulisan, create/update master, provenance snapshot, pembacaan runtime, fingerprint, rollback kegagalan snapshot, pemulihan ukuran, penahanan pemulihan setelah edit, dan no-op identik. Database uji terisolasi dibuat dan dibersihkan; tidak mengimpor data bisnis ke database aplikasi.
- `C:\xampp\php\php.exe tests/stockopname_zahir_views_test.php`: lulus rendering, escaping, token, form langsung, dan panduan ukuran.
- `node tests/stockopname_zahir_modal_test.mjs`: lulus alur unggah langsung dan pencegahan submit ganda.
- `C:\xampp\php\php.exe tests/stockopname_zahir_local_health.php`: skema lokal siap dan referensi aktif dapat dibaca tanpa jaringan Zahir.
- Validasi read-only CSV referensi lokal `db/zahir-stockopname-44991620-786f-4389-9af0-c6956ac33aba.csv`: seluruh **2.068 baris** valid dengan P/L/T; tidak diimpor ke database aplikasi. Contoh kontrak delapan kolom (3 baris) juga lulus. Jalankan `tests/stockopname_zahir_dimensions_test.php --csv <path>` untuk pemeriksaan file tanpa penulisan.
- PHP lint untuk file yang berubah dan `git diff --check`.

Suite luas `tests/stockopname_zahir_snapshot_test.php` berhenti pada assertion **preview/print uses resigned active asset**. Kegagalan yang sama direproduksi memakai validator/model importer dari HEAD sebelum pekerjaan ini, dengan controller/model opname saat ini; bukan kegagalan baru yang diperkenalkan penambahan ukuran. Bukti baseline lokal: `C:/Users/bram/AppData/Local/Temp/zahir-dim-baseline-abb9dd07370841a1940f199fa359c151/result.log`. Bagian QR tersebut belum diselesaikan pada pekerjaan impor ukuran ini; suite luas tidak dinyatakan lulus penuh.

Implementasi ini belum diunggah ulang ke Hostinger. Tidak ada impor CSV bisnis atau SQL migrasi yang dijalankan di production pada pekerjaan ini.
