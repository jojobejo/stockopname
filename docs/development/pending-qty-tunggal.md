# Pending menggunakan qty

> Aturan aktif: kelompok pending adalah nama barang + expired date saja. Kode barang diabaikan. Lihat pending-kelompok-nama-expired.md.

Import Excel, input manual, dan edit menyimpan qty langsung tanpa konversi dimensi. qty wajib bilangan bulat positif sampai 2147483647. Template delapan kolom tetap kompatibel; qty_pcs dan qty_box diabaikan dan boleh kosong. Form manual menggunakan satu input Qty. Duplikat tetap dilewati berdasarkan faktur + nama + expired.

Verifikasi: suite pending import dan pencocokan nama dengan database, fixture di-rollback.
