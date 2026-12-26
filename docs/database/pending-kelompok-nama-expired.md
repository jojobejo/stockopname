# Database pending nama dan expired

> Pembaruan duplikat: hanya baris sumber identik yang diabaikan; qty berbeda tetap masuk. Lihat pending-impor-baris-identik.md. Pengelompokan stok tetap nama + expired.

Tidak ada perubahan skema, migrasi, atau pembaruan massal data. Query membaca SUM(qty) per nama barang ternormalisasi + expired date. Kode dan lot tidak membatasi join. Saldo pembanding adalah saldo buku dasar kelompok + qty pending kelompok, sekali. Marker pending legacy dikurangi dari saldo tertanam agar tidak dihitung dua kali. Kolom qty_box/qty_pcs tidak dipakai untuk mengonversi qty pending.

Setiap baris detail master dengan nama + expired sama menampilkan total pending kelompok yang sama; jangan menjumlah ulang nilai detail antar kode/lot.
