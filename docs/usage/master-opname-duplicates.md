# Panduan Duplikasi Master Opname

## Hapus semua sekaligus

1. Klik **Hapus Semua Duplikasi** di atas daftar. Sistem menghitung seluruh kelompok, termasuk yang ada di halaman berikutnya.
2. Konfirmasi menampilkan **jumlah baris yang dihapus** dan **jumlah kelompok yang diproses**. Contoh: kelompok A berisi 3 data dan kelompok B berisi 2 data, maka total yang dihapus 3 baris dari 2 kelompok.
3. Setujui konfirmasi untuk menghapus. Setiap kelompok menyisakan **1 data dengan ID terkecil**, dengan qty semula. Pilihan radio per kelompok tidak dipakai oleh tombol hapus semua.
4. Hasil penghapusan muncul di atas daftar. Bila data master berubah sejak konfirmasi disiapkan atau konfirmasi melewati 10 menit, operasi ditolak; klik tombol kembali untuk melihat jumlah terbaru. Bila tidak ada duplikasi, tombol dinonaktifkan.

Untuk memilih sendiri data yang disimpan, gunakan penghapusan per kelompok berikut sebelum menjalankan hapus semua.

## Hapus per kelompok

1. Masuk sebagai **superadmin**, kemudian buka **Master Opname**.
2. Klik tab **Duplikasi Master Opname**. Daftar dimuat saat tab dibuka; gunakan **Muat ulang** untuk memperbarui.
3. Periksa kelompok dengan nama barang, qty, dan expired date yang sama. Nama harus persis, termasuk kapitalisasi dan spasi. Halaman menampilkan maksimal 10 kelompok; gunakan tombol Sebelumnya/Berikutnya.
4. Klik baris data yang ingin disimpan. Baris terpilih berwarna hijau dengan label **Disimpan**. ID, kode barang, lot, dan sumber langsung terlihat; buka **Detail** untuk qty box/pcs, pending qty, QR, dan tanggal pembuatan. Pilihan awal adalah ID terkecil, bukan rekomendasi kualitas data.
5. Klik **Hapus N duplikat**. Angka N menunjukkan jumlah data yang dihapus. Periksa ID yang disimpan pada bagian bawah kartu dan pada konfirmasi sebelum melanjutkan.
6. Setelah dikonfirmasi, seluruh anggota lain dalam kelompok tersebut dihapus permanen. Contoh: tiga baris sama dengan ID 10, 11, 12; pilih ID 11, maka ID 10 dan 12 dihapus dan ID 11 tetap dengan qty semula.

Hasil penghapusan muncul di atas daftar. Jika ada pesan data berubah/sudah diproses, muat ulang dan tinjau pilihan lagi. Jika koneksi gagal, muat ulang untuk memastikan hasil sebelum mencoba kembali. Kelompok yang sudah menyisakan satu baris akan hilang dari daftar duplikasi; baris yang dipertahankan tetap ada di Master Opname. Bila daftar kosong, halaman menampilkan pesan tidak ada duplikasi. Navigasi halaman hanya muncul bila diperlukan.

Penghapusan tidak menjumlahkan qty. Kode barang, lot, atau sumber yang berbeda tetap dapat tergolong duplikat bila tiga kriteria utama sama. Pertimbangkan kebutuhan operasional sebelum mengonfirmasi. Fitur ini tidak tersedia untuk akun selain superadmin dan tidak mencegah duplikasi baru dari impor/input berikutnya.
