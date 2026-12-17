# Penyimpanan pengaturan cakupan supervisor

Tidak ada perubahan skema, migrasi baru, atau seed saat fitur dipasang. Pembagian supervisor saat ini tetap sampai superadmin menyimpan formulir.

Perubahan aplikasi hanya melakukan UPDATE `tb_karyawan.wilayah_id` untuk satu ID akun dengan jobdesk `SUPERVISIOR_OPNAME` atau `SUPERVISOR_OPNAME`. `updated_at` mengikuti perilaku otomatis database. Password, username, role, tim, dan kolom `wilayah` tunggal tidak diubah.

Format penyimpanan tetap CSV ID integer positif yang unik dan berurutan, misalnya `1,3,15`. ID harus ada di `tb_wilayah`; cakupan minimal satu ID dan maksimal 225 karakter sesuai skema saat ini. Lokasi dapat dipakai oleh lebih dari satu supervisor. Semua lokasi master, termasuk 16–17 dan lokasi baru, tersedia sebagai pilihan.

Formulir membawa nilai `original_coverage`. Model membandingkannya dengan database sebelum UPDATE dan menjadikannya kondisi UPDATE. Jika cakupan sudah diganti oleh pengguna/sesi lain, penyimpanan ditolak dan superadmin diminta memuat ulang. Ini tidak menambahkan tabel audit atau histori perubahan.

Untuk koreksi penugasan, pilih ulang lokasi melalui aplikasi dan simpan. Jangan menjalankan ulang `scripts/update_supervisor_wilayah.php --apply` kecuali memang ingin mengembalikan pembagian awal 1–15, karena runner tersebut menimpa pembagian khusus sesuai migrasi awal.

Tes `tests/supervisor_configuration_test.php` memakai transaksi database dan rollback sehingga tidak mengubah konfigurasi operasional.
