# Database filter status pending

Tidak ada perubahan skema, migrasi, atau pembaruan data bisnis. Filter hanya membaca tabel pending dan master. Perlu Dipetakan Kembali berarti NOT EXISTS master dengan nama barang ternormalisasi dan expired date sama. Masuk Pembanding memakai EXISTS dengan syarat yang sama. Kode barang dan lot tidak membatasi kecocokan. Status dihitung langsung dari master, bukan kolom status tersimpan, sehingga perubahan pemetaan tercermin saat daftar dimuat ulang.

Filter count dan rows identik; EXISTS mencegah duplikasi hasil ketika beberapa kode/lot master memiliki nama + expired sama. Penambahan qty pending ke stok buku tidak berubah.
