# Master Opname Qty 0 — aplikasi

Tanggal: 15 Desember 2026.

## Tujuan dan implementasi

Menyediakan master tambahan bagi barang/expired date dengan saldo awal nol agar operator dapat mencatat hasil fisik melalui input manual tanpa menunggu katalog Zahir. Pengelolaan hanya tersedia bagi Superadmin.

Pada `admin/stockopname/master_opname`, tab **Data Master Opname Qty 0** ditambahkan setelah **Data Master Barang**. Tab memuat daftar dengan pencarian kode/nama/tanggal dan pagination 50 baris, template CSV, impor CSV, dan ekspor Excel XLSX sesuai pencarian. Halaman/filter Qty 0 lama tetap memiliki fungsi sebelumnya; tab baru membaca tabel terpisah.

Endpoint baru menggunakan prefix `admin/stockopname/master_opname/master-qty-zero/`: `list`, `import`, `template`, `export-excel`. Semua memeriksa Superadmin di server; impor memerlukan POST, action token aplikasi dan CSRF jika diaktifkan.

CSV menerima delimiter koma, titik koma, atau tab, termasuk UTF-8 BOM. Header berurutan: `kode_barang,nama_barang,expired_date,qty_lot,p,l,t`. Tanggal menerima YYYY-MM-DD, DD/MM/YYYY atau DD-MM-YYYY; kode/nama wajib diisi, maksimal 50/255 karakter. Qty lot wajib 0. P/L/T bilangan bulat nonnegatif, produk maksimal 2147483647, mengikuti konversi box aplikasi. Dimensi nol tetap dapat dipakai untuk input pcs; input box memerlukan produk dimensi positif. Batas 5 MB dan 20.000 baris. Seluruh CSV divalidasi sebelum penulisan; duplikat kode/tanggal dalam satu CSV ditolak. Impor memakai transaksi dan upsert kode/tanggal, tanpa menghapus data di luar CSV.

Excel ditulis dengan ZipArchive sebagai XLSX standar; kode dan seluruh nilai disimpan sebagai inline string untuk mempertahankan nol awal dan mencegah formula dari data CSV. Tidak membutuhkan library PhpSpreadsheet yang belum tersedia di instalasi ini.

## Integrasi input manual

Di `stockopname/input`, selector **Input Manual** menyajikan satu pilihan per nama dari gabungan `stockopname_master_item` dan `stockopname_master_qty_zero`. Duplikat nama lintas kode/lot/sumber, perbedaan kapitalisasi, spasi tepi dan tanda `*` digabung sebelum pencarian/pagination. Pilihan tidak memerlukan label atau pemilihan sumber terpisah. Pencarian tetap mendukung semua kode barang yang terkait dengan nama tersebut. Identitas internal `MN|base64(nama_normal)` mewakili nama, bukan kode atau ID salah satu tabel.

Expired date adalah gabungan kedua master untuk nama terpilih, unik berdasarkan tanggal dan diurutkan menaik. Bila nama/tanggal tersedia di kedua tabel, baris master opname diprioritaskan. Jika masih ada beberapa kode/lot pada nama/tanggal yang sama, pemilihan deterministik berdasarkan kode lalu ID. Dimensi yang ditampilkan sama dengan yang digunakan server saat simpan. Tanggal yang hanya ada di master qty 0 memakai dimensi tabel tambahan.

Penyimpanan memeriksa ulang nama/tanggal melalui query gabungan, lalu menyimpan kode, nama, dimensi, no lot dan source_id dari baris yang terpilih. Sumber qty 0 tetap menggunakan ID 0 agar tidak merujuk master utama. Scan code mencatat `MANUAL|OPNAME|kode|tanggal` atau `MANUAL|Q0|kode|tanggal`. Tim/wilayah tetap berasal dari akun operator. Tidak ada ketergantungan Zahir/master barang lokal untuk pilihan gabungan.

Pilihan Opname Request juga memakai nama gabungan yang sama; parameter `include_qty_zero=1` dikirim selector manual dan request. Teks pilihan hanya nama barang, tanpa kode atau label sumber. Request menyajikan dropdown expired date dari endpoint gabungan yang sama dengan manual: unik per tanggal dan diurutkan menaik. Tersedia opsi Input tanggal baru yang membuka field DD/MM/YYYY. Tanggal yang dipilih diisikan ke request_expired_date untuk serialisasi form. Mengganti barang mengosongkan tanggal; respons asinkron lama diabaikan berdasarkan nomor generasi. Jika pengambilan opsi gagal, pengguna tetap dapat memilih Input tanggal baru. Request mengambil kode/dimensi dari pasangan nama/tanggal bila tersedia, atau baris perwakilan nama untuk tanggal baru; prioritas sumber master opname, lalu kode dan ID. Dimensi tampilan mengikuti pilihan tanggal atau dimensi perwakilan untuk tanggal baru. Kolom Nomor Lot dihapus dari form request dan validasi kesiapan form. Server menetapkan no_lot sebagai string `0`, termasuk bila form lama masih mengirim nomor lot lain. Operator dapat memilih tanggal master atau mengisi tanggal baru; tanggal request tidak diwajibkan sudah ada pada master. Identitas nama diperiksa ulang sebelum penyimpanan, dan source_id request tetap 0. Request tetap masuk antrean Request Master Item. Alur scan QR tetap memakai validasi sebelumnya. Format pilihan lama tetap diterima server untuk form yang sudah terbuka sebelum pembaruan; form yang dimuat ulang memakai pilihan gabungan.

## Verifikasi

- `C:\xampp\php\php.exe tests/stockopname_qty_zero_test.php --migrate`: lulus; migrasi diterapkan pada database lokal terkonfigurasi. Menguji CSV invalid, tanggal kabisat, BOM, kode nol awal, XML XLSX, impor/upsert, deduplikasi nama/tanggal lintas sumber/kode/lot, pagination sesudah deduplikasi, prioritas dimensi dan lookup database. Data uji dibatalkan melalui rollback.
- `tests/stockopname_qty_zero_input_test.php`: lulus; mencakup suite scan/manual sebelumnya, simpan sumber baru, expired date tanpa Zahir, penolakan kode/tanggal palsu, pembatasan akses, request nama gabungan oleh operator/supervisor dengan tanggal baru dan penolakan identitas request palsu.
- `tests/stockopname_read_smoke.php`, `tests/master_opname_status_test.php`, `tests/stockopname_zahir_catalog_test.php`: lulus.
- PHP lint berkas yang diubah/ditambahkan dan `git diff --check`: lulus.

UAT melalui browser dengan sesi Superadmin/operator dan membuka hasil XLSX menggunakan Microsoft Excel belum dilakukan. Data operasional CSV belum diimpor. Panduan pemakaian: `docs/usage/master-opname-qty-zero.md`. Perubahan skema dan deployment: `docs/database/master-opname-qty-zero-20261215.md`.

Pengujian tambahan expired date request: pilihan gabungan unik/berurutan diuji terhadap database; penyimpanan tanggal master memakai kode/dimensi pasangan terpilih; tanggal baru tetap masuk antrean dan tanggal kalender tidak valid ditolak. PHP lint, JavaScript syntax, dan git diff --check lulus. UAT browser belum dijalankan.

## Verifikasi ulang alur Opname Request — 15 Desember 2026

Permintaan verifikasi: memastikan pilihan expired date tidak duplikat, tanggal baru dapat disimpan, dan nomor lot otomatis 0.

- `node tests/stockopname_request_form_test.mjs`: lulus. Menguji JavaScript form yang diekstrak dari view dengan DOM/event double: deduplikasi opsi, pilihan tanggal master dan dimensi, input tanggal baru yang mengaktifkan simpan, reset setelah ganti barang, pengabaian respons lama, fallback tanggal baru saat AJAX gagal, serta absennya kolom nomor lot.
- `C:\xampp\php\php.exe tests/stockopname_request_integration_test.php`: lulus. Menjalankan controller dan model asli dengan database terkonfigurasi di dalam transaksi, menggunakan input/session/output pengujian dan tanpa menjalankan ensure DDL. Duplikat tanggal pada master utama (dua lot) dan master qty 0 menghasilkan dua tanggal unik. Request untuk tanggal master utama, tanggal khusus qty 0, serta tanggal baru 15/03/2029 benar-benar ditulis dan dibaca kembali dari stockopname_master_manual_item. Ketiganya berstatus Request Master Item dengan no_lot string 0, kode/dimensi dan qty sesuai sumber. Kiriman request_no_lot bernilai MANIPULASI tetap disimpan sebagai 0. Tanggal 31/02/2029 ditolak.
- `C:\xampp\php\php.exe tests/stockopname_qty_zero_input_test.php`: lulus termasuk regresi scan/manual dan request operator/supervisor.
- Lint PHP test integrasi dan git diff --check lulus.

Tidak ditemukan kegagalan pada skenario tersebut; tidak ada perubahan kode aplikasi dalam verifikasi ulang ini. Test form merupakan simulasi DOM/event, bukan sesi browser interaktif. Seluruh fixture master dan request database telah di-rollback dan diverifikasi tidak tersisa. Tidak ada perubahan skema database.

## Pemeriksaan modul Master Opname Qty 0 — 15 Desember 2026

Audit langsung menemukan 7.333 baris di tabel tambahan, seluruh qty_lot 0 dan tidak ada pasangan kode/expired date duplikat. Kode terpanjang 10 karakter; tidak ada kode operasional melebihi 50 karakter pada saat pemeriksaan.

Ditemukan perbedaan kapasitas kode: tabel tambahan VARCHAR(100), sedangkan tabel antrean/manual dan hasil opname VARCHAR(50). Validasi CSV diperbaiki menjadi maksimum 50 karakter untuk menghindari pemotongan kode saat input. Tabel tambahan tidak diubah dan data operasional tidak dimodifikasi. Batas nama tetap 255 karakter. Pengujian tambahan membuktikan kode 50 karakter diterima, 51 karakter ditolak sebelum penulisan.

`tests/stockopname_qty_zero_admin_test.php` lulus dengan controller/model dan database asli (session/input/output pengujian): impor 52 fixture, daftar halaman pertama 50 + halaman kedua 2 tanpa pengulangan, pencarian kosong, sumber ekspor seluruh hasil filter, serta penolakan list/import/template/export untuk Admin Stockopname, operator dan supervisor. Test juga menjalankan ulang integrasi request. Seluruh fixture dibatalkan melalui rollback.

`tests/stockopname_qty_zero_test.php` lulus untuk CSV valid/invalid, upsert, XLSX valid, nama/tanggal gabungan, serta kesesuaian dimensi. Pengujian ini memvalidasi parser dan penulisan model; upload multipart melalui browser interaktif belum diuji. Tidak ada perubahan skema dan tidak ada data uji tersisa.