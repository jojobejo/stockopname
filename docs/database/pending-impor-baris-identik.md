# Database impor pending baris identik

Tidak membutuhkan perubahan skema atau migrasi. Pemeriksaan duplikat mencakup kd_do, tgl_transaksi, kode_barang, nama_barang, expired_date, no_lot, qty. Kolom teks diperiksa secara BINARY agar perbedaan sumber tidak hilang karena kolasi. Nomor source_row dan kolom audit dikecualikan. qty_pcs/qty_box tetap nol untuk impor baru, tidak membedakan baris. Tidak menimpa data tersimpan.

Saldo pembanding tetap buku dasar + SUM(qty pending) per nama ternormalisasi + expired; kode/lot diabaikan dalam agregasi. Upload ulang dapat melengkapi baris yang dahulu terlewati, sementara baris identik yang sudah ada dilewati. Tidak ada perbaikan data bisnis otomatis saat deployment. Pemeriksaan aplikasi belum dilindungi unique constraint untuk upload serentak; jalankan satu unggahan pada satu waktu.
