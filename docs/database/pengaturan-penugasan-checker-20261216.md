# Database pengaturan penugasan checker

Tidak ada perubahan skema atau migrasi/seed baru. Penugasan operasional tetap sampai superadmin menyimpan perubahan dari halaman Konfigurasi Wilayah.

Endpoint hanya memperbarui `tb_karyawan.tim` dan `tb_karyawan.wilayah` untuk satu ID akun dengan `jobdesk=STOCKOPNAME`. `updated_at` mengikuti perilaku otomatis database. Kolom `tim_id`, `wilayah_id`, username, password, role dan atribut akun lainnya tidak diubah. Aplikasi login/input opname yang ada memakai kolom `tim` dan `wilayah` tersebut.

Tim wajib integer 1 atau 2. Wilayah wajib ID positif yang terdapat pada `tb_wilayah`. Duplikasi pasangan tim/wilayah pada beberapa akun diperbolehkan. Lokasi lama 16–17 tetap dapat dipilih secara eksplisit selama masih ada dalam master.

Form mengirim `original_tim` dan `original_wilayah`. Kedua nilai dibandingkan dengan database lalu dijadikan kondisi UPDATE bersama ID dan jobdesk. Jika penugasan sudah berubah oleh sesi/proses lain, penyimpanan ditolak dengan permintaan memuat ulang halaman. Penyimpanan tim dan wilayah merupakan satu UPDATE atomik.

Hasil opname lama tidak diubah atau dipindahkan, termasuk nilai tim/wilayah pada transaksi yang telah tercatat. Session checker yang sedang login masih menyimpan penugasan lama, sehingga user wajib logout dan login ulang sebelum input berikutnya.

Untuk mengoreksi penugasan, pilih ulang tim/lokasi melalui aplikasi. Fitur ini tidak membuat tabel histori perubahan. Daftar CSV seed sebelumnya merupakan daftar penugasan awal, bukan laporan konfigurasi terkini setelah diedit dari aplikasi.

Tes database `tests/checker_configuration_test.php` menggunakan transaksi dan rollback; tidak meninggalkan perubahan pada akun operasional.
