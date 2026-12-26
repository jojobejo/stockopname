# Penggunaan pending nama dan expired

> Pembaruan duplikat: hanya baris sumber identik yang diabaikan; qty berbeda tetap masuk. Lihat pending-impor-baris-identik.md. Pengelompokan stok tetap nama + expired.

Isi nama barang, expired date dan qty total dengan benar. Kode barang boleh berbeda; hanya informasi. Pending dengan nama + expired sama dijumlah, termasuk dari faktur berbeda. Nama atau expired berbeda tidak ikut kelompok tersebut. qty_pcs/qty_box Excel diabaikan.

Contoh master dua kode dengan nama dan expired sama, qty 100 + 100. Pending dari tiga faktur berbeda 12 + 8 + 7 menjadi total 27, sehingga stok buku pembanding menjadi 227. Pending hanya ditambahkan sekali ke kelompok.

Duplikat faktur + nama + expired dilewati, walaupun kode berbeda. Nama/expired tanpa pasangan master perlu pemetaan admin.
