# Qty pending per kode barang

> Riwayat aturan sebelumnya, sudah diganti. Aturan aktif: nama barang + expired date; kode diabaikan. Lihat pending-kelompok-nama-expired.md.

Isi nama barang, kode barang, expired date, dan qty total dengan benar. Sistem menjumlah qty hanya jika ketiganya sama. Nama dan expired sama dengan kode berbeda tetap terpisah. Faktur berbeda tetap masuk dan dijumlah pada kelompok barang yang sesuai. Faktur + nama + kode + expired yang sama diabaikan saat impor. qty_pcs dan qty_box tetap diabaikan.

Contoh: kode A pending 12 dan 8 menjadi 20; kode B dengan nama dan expired sama, pending 7 tetap 7. Pending tanpa pasangan ketiga field pada master ditandai belum cocok, dan tidak ditambahkan ke kode lain.
