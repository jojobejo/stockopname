# Database daftar Qty 0 dan QR cetak

Tidak ada tabel, kolom, atau indeks baru untuk fitur ini. Sumber card dan daftar adalah `stockopname_master_item` dengan `COALESCE(qty,0)=0`, bukan tabel impor tambahan `stockopname_master_qty_zero` pada tab Superadmin.

Penyamaan ukuran/tampilan QR dengan katalog biasa hanya mengubah view, CSS, dan pemetaan data untuk template cetak. Tidak ada perubahan database, payload QR, atau pembuatan ulang file QR untuk penyesuaian visual ini.

Generator memperbarui metadata QR existing melalui `mark_qrcode_success`: `qrcode_value`, `qrcode_file`, `qrcode` bila tersedia, status `DONE`, flag retry, pesan error, dan timestamp QR. Nilai stok buku, kode/nama/tanggal/lot/dimensi, data referensi Zahir, dan hasil opname tidak diubah oleh proses generate atau print. Kesiapan kolom memakai `ensure_qrcode_columns` existing; instalasi lama yang belum lengkap dapat memerlukan ALTER yang sudah menjadi bagian mekanisme existing tersebut.

Payload QZ merujuk ID master, expired date, dan fingerprint kode/nama. File baru ditempatkan pada `assets/qrcode/stockopname/QZ_<id>_<hash>.png`. Generate ulang identitas yang sama menggunakan metadata dan file sama. File hilang dibuat kembali. Identitas berubah menghasilkan payload dan nama file baru sehingga label lama tidak dapat dibaca sebagai identitas baru. QR Manual MQ yang valid dipertahankan.

Pembuatan QR menggunakan transaksi InnoDB dan `SELECT ... FOR UPDATE` pada ID yang qty bukunya nol. Kegagalan generator/update metadata membatalkan transaksi dan membersihkan file yang baru dibuat. Proses generate tidak menghapus master. Print membaca ulang ID dan status file pada saat permintaan; pilihan hilang, qty sudah positif, atau QR belum siap ditolak seluruhnya. Proses print tidak menulis database. Karena status dapat berubah setelah pratinjau dibuka, petugas tetap perlu memastikan label sesuai barang saat dipakai.

## Tambah dan hapus master Qty 0

Tidak ada perubahan skema. Tambah memakai tabel `stockopname_master_item` existing dengan kode/nama/tanggal/lot/dimensi dari form, `qty=qty_box=qty_pcs=0`, dan `qrcode_status=PENDING`. Default lot `0`, default dimensi 0. Pemeriksaan duplikasi kode + expired + lot serta insert berada dalam transaksi dengan advisory lock bernama sama seperti pembuatan QR Manual. Tidak ada penulisan ke katalog Zahir atau tabel hasil opname saat tambah master.

Hapus menggunakan ID dan `COALESCE(qty,0)=0` di bawah row lock. Referensi diperiksa pada `stockopname_opname`, `stockopname_manual_input`, `stockopname_master_manual_item`, dan `stockopname_pending`: source_id atau identitas kode/tanggal/lot bila kolom tersedia; pending diperiksa berdasarkan kode/tanggal tanpa lot. Referensi snapshot `stockopname_zahir_qrlotexp.master_id` dan recycle bin `stockopname_recyclebin_input.original_source_id` juga menghalangi penghapusan. Penghapusan tidak melakukan cascade ke tabel lain, dan tidak menghapus file QR. Bila referensi ada atau qty berubah positif, transaksi dibatalkan. Setelah master hilang, QR lama tidak lolos lookup berdasarkan ID/metadata.

Uji tambah/hapus memakai temporary table master dan temporary table referensi pada koneksi pengujian, tanpa mengubah data operasional. Pemeriksaan meliputi stok dipaksa nol, kode nol awal, duplikasi, hubungan histori, qty positif, penghapusan ID terpilih, dan penolakan scan QR master terhapus.

Lookup dan simpan scan QZ menggunakan alur opname existing dengan `stockopname_opname.source_id` merujuk ID master yang dipindai dan `input_source=scan_qrcode`.

Verifikasi menggunakan temporary table pada koneksi terpisah serta folder gambar sementara. Tidak ada script migrasi baru atau pembaruan massal data operasional.
