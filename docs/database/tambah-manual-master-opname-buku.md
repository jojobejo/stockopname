# Database — Tambah Manual Master Opname Buku

Tidak memerlukan perubahan skema atau migrasi database.

No. lot bersifat opsional pada penambahan manual. Nilai yang tidak diisi disimpan sebagai string kosong (`''`) pada `no_lot`, sesuai normalisasi model yang sudah ada. Pemeriksaan duplikat tetap menggunakan kombinasi kode barang, expired date, dan no. lot, termasuk lot kosong.

Alur menggunakan `M_Stockopname::create_master_barang_from_source()` yang sudah tersedia:

- Membaca barang dari `tb_master_barang_all` berdasarkan `source_id`, termasuk kode, nama, P, L, dan T.
- Memastikan dimensi `P × L × T` lebih dari nol dan kombinasi kode barang, expired date, serta no. lot belum terdaftar.
- Menulis baris baru ke `stockopname_master_item`: `kode_barang`, `nama_barang`, `qty`, `qty_box`, `qty_pcs`, `dimensi`, `expired_date`, dan `no_lot`.
- Menghitung `qty = (qty_box × dimensi) + qty_pcs` di server; total pada modal hanya pratinjau.
- Mengisi `qrcode_status = PENDING` dan `qrcode_retry_flag = 0` jika kolom tersebut tersedia. QR dapat dibuat melalui fungsi Generate QR yang sudah ada.

Penambahan ini mencatat stok buku. Tidak membuat baris hasil hitung fisik di `stockopname_opname`.
