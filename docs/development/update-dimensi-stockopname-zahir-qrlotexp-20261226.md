# Development: SQL update dimensi snapshot Zahir

Permintaan: membuat query SQL update `stockopname_zahir_qrlotexp` berdasarkan Excel yang disediakan.

Deliverable berupa script SQL di `docs/database/update-dimensi-stockopname-zahir-qrlotexp-20261226.sql`. Tidak ada perubahan kode aplikasi atau modul baru. Dokumentasi database dan cara menjalankan tersedia terpisah di `docs/database/update-dimensi-stockopname-zahir-qrlotexp-20261226.md`.

Struktur target diperiksa dari `database/sql/stockopname_zahir_snapshot.sql`: `id` adalah primary key, dan empat kolom ukuran bertipe INT nullable. Sumber Excel dibaca langsung dari XML workbook tanpa mengubah file sumber. Terdapat 40.010 baris dengan ID unik; nilai disalin sesuai kolom, bukan dihitung ulang.

Sesuai arahan pengguna, SQL menggunakan 40.010 perintah UPDATE langsung berdasarkan ID tanpa temporary table. Perubahan dibatasi pada `p`, `l`, `t`, dan `dimensi`. ID yang tidak ditemukan dilewati oleh WHERE dan tidak membatalkan UPDATE lainnya; tidak ada pemeriksaan otomatis ID hilang. Transaksi ditutup dengan COMMIT otomatis.

Validasi mencakup ID unik, tipe dan rentang integer, konsistensi hasil kali dimensi, dan kesamaan seluruh tuple SQL terhadap sumber. Seluruh 40.010 UPDATE langsung diverifikasi terhadap tuple awal yang sudah dicocokkan dengan Excel. Eksekusi database dan uji aplikasi tidak dilakukan karena cakupan permintaan hanya pembuatan query.
