# Database — Hapus item Master Opname

Tidak ada perubahan skema atau migrasi.

Penghapusan memakai transaksi dan mengunci baris `stockopname_master_item` berdasarkan ID dengan `FOR UPDATE`. Pemeriksaan relasi mengikuti fungsi hapus Qty 0 yang sudah ada: `source_id` atau kombinasi kode barang/expired/lot pada tabel operasional. Pending diperiksa berdasarkan kode dan expired tanpa pembatasan lot. Snapshot `stockopname_zahir_qrlotexp.master_id` serta histori `stockopname_recyclebin_input.original_source_id` juga menghalangi penghapusan.

Hanya ID master terpilih yang dihapus; tidak ada penghapusan berantai pada hasil opname atau tabel operasional. Jika relasi ditemukan atau transaksi gagal, perubahan dibatalkan. File QR tidak dihapus; label yang mengacu pada master yang dihapus tidak lagi memiliki baris master tersebut.
