# Database tambah akun checker

Tidak ada perubahan skema atau migrasi baru. Akun dibuat pada `tb_karyawan` hanya setelah superadmin menyimpan form **Tambah akun checker**.

Payload INSERT ditentukan server:

| Kolom | Nilai |
|---|---|
| nm_karyawan | Nama dari form, wajib, maksimal 100 karakter |
| username | Trim dan huruf kecil, 2–50 karakter, huruf/angka/garis bawah |
| password | `password_hash('1234', PASSWORD_DEFAULT)` |
| nik | `SO` + 20 karakter hex acak, identitas teknis akun |
| jobdesk | STOCKOPNAME |
| departemen | LOGISTIK |
| akses_lv | 2 |
| status | 1 |
| tim | 1 atau 2 sesuai form |
| wilayah | ID yang tersedia di tb_wilayah |

Kolom lainnya mengikuti default tabel yang sudah ada. NIK teknis bukan NIK HR yang telah diverifikasi. Akun lama dan hasil opname tidak diubah.

Sebelum INSERT, model memeriksa username pada `tb_karyawan` dan pada `tb_users` jika tabel/kolom tersedia, tanpa membedakan kapital atau spasi luar. MySQL/MariaDB advisory lock per database dan username (`GET_LOCK`, timeout 5 detik) mencegah request simultan dari fitur ini membuat username yang sama. Lock dilepas melalui `finally`. Mekanisme ini tidak menggantikan unique constraint untuk penulis dari modul lain; tidak ada penambahan constraint pada tabel legacy dalam perubahan ini.

Form tidak mengirim password dan role sebagai pilihan. Nilai 1234 di-hash setiap pembuatan akun. Field tambahan dari request tidak diteruskan ke INSERT.

Tidak ada SQL seed akun tetap karena nama/username baru ditentukan saat penggunaan. Tes memakai transaksi InnoDB dan rollback, termasuk penghapusan otomatis akun uji melalui rollback; data akun operasional tidak bertambah selama verifikasi.
