# Modal Input Opname: jarak field dan Qty otomatis

Tanggal: 16 Desember 2026.

## Perubahan aplikasi

Pada detail input opname, modal Input Opname menggunakan CSS grid dengan gap 14 px, serta 12 px pada layar kecil. Kartu tidak lagi menggabungkan tinggi 100% dengan margin bawah yang membuat baris saling menempel. CSS dibatasi pada modal ini.

Expired Date dan Tim Opname berada di baris pertama. Baris berikutnya menampilkan Qty Box, Qty PCS, dan kolom hasil bernama Qty. Kolom hasil memanfaatkan field Qty Total sebelumnya, bersifat readonly, dan diperbarui ketika box, pcs, atau expired date berubah. Pada layar di bawah 576 px, field disusun satu kolom.

Rumus: `Qty = Qty Box × Dimensi + Qty PCS`. Dimensi mengikuti master expired date terpilih. Nilai dimensi 0 tetap digunakan sebagai 0, tanpa diganti dimensi barang lain. Server tetap menghitung qty dari master dan input box/pcs saat menyimpan.

## Penggunaan

1. Buka detail barang, lalu klik Input Opname.
2. Pilih Expired Date dan Tim Opname.
3. Isi Qty Box dan Qty PCS. Qty otomatis menampilkan total dalam pcs; contoh dimensi 12, box 2, pcs 3 menghasilkan Qty 27.
4. Isi keterangan, lalu klik Simpan Input.

## Database

Tidak ada perubahan skema atau migrasi database. Kolom Qty merupakan hasil perhitungan yang mengikuti mekanisme penyimpanan aplikasi yang sudah tersedia.

## Verifikasi

PHP lint, pemeriksaan sintaks JavaScript, dan `git diff --check` lulus. Fungsi asli dari view diuji menggunakan Node VM untuk lima kombinasi dimensi/box/pcs, termasuk dimensi 0 dan perubahan dimensi. Pemilihan dimensi master 0, dimensi positif, dan fallback saat master tidak tersedia juga lulus. Tampilan browser dan penyimpanan melalui UI belum diuji.
