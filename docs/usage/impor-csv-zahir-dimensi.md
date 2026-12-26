# Import P/L/T dan dimensi referensi Zahir

1. Buka `admin/stockopname/master_opname`, lalu tab katalog Master Barang dan card **Referensi Zahir – Impor CSV**.
2. Siapkan CSV UTF-8 dengan delimiter koma dan header berikut, sesuai urutan:

```csv
kode_barang,nama_barang,expired_date,qty_lot,p,l,t,dimensi
QCONTOH,Barang Contoh,2028-01-01,120,2,3,4,24
```

3. Isi P/L/T lengkap dengan bilangan bulat 0 atau lebih. Dimensi harus sama dengan `P × L × T`; contoh `2 × 3 × 4 = 24` PCS per box. Boleh mengosongkan kolom dimensi supaya sistem menghitungnya.
4. Pilih file dan klik **Impor sekarang**. Nama/ukuran master diperbarui dan referensi CSV aktif diganti sesuai file lengkap tersebut.
5. Periksa ringkasan jumlah barang baru/master diperbarui. Jika ada kesalahan, perbaiki baris data yang disebut; seluruh impor dibatalkan jika ada error.

CSV lama dengan tujuh kolom (`kode_barang,nama_barang,expired_date,qty_lot,p,l,t`) tetap diterima dan dimensi dihitung otomatis. CSV empat kolom inti juga tetap diterima.

Kosongkan **semua** P/L/T/dimensi untuk mempertahankan ukuran existing. Untuk barang baru tanpa ukuran, nilai awalnya 0. Angka `0` yang ditulis eksplisit akan memperbarui ukuran menjadi 0; angka tersebut berbeda dari sel kosong. P/L/T hanya sebagian, nilai negatif/pecahan/teks, produk di atas 2147483647, atau dimensi yang berbeda dari produk akan ditolak. Satu kode dengan beberapa expired harus memiliki ukuran yang sama pada semua baris yang ukurannya diisi.

File tetap merupakan pengganti lengkap referensi aktif, bukan tambahan sebagian data. Hasil hitung fisik opname yang sudah tersimpan tidak dihitung ulang oleh impor ukuran. Ukuran baru dipakai oleh katalog dan input berikutnya yang membaca master lokal.

File identik yang masih aktif tetap dianggap sudah diimpor (no-op), sehingga tidak menimpa edit ukuran lokal. Jika file tujuh kolom pernah diimpor ketika ukuran masih diabaikan, ekspor ulang dengan delapan kolom dan isi dimensi agar menjadi file baru. Untuk contoh sintetis, lihat [contoh CSV](../contracts/zahir-csv-v1.example.csv).

Pemulihan melalui **Pulihkan impor sebelumnya** pada halaman impor standalone akan mengembalikan perubahan ukuran existing yang tercatat pada batch, selama ukuran tersebut belum diedit lagi setelah impor. Master baru dan ID master tetap dipertahankan.
