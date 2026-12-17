# Panduan Master Opname Qty 0

## Superadmin

1. Buka `admin/stockopname/master_opname` dan pilih tab **Data Master Opname Qty 0** di sebelah **Data Master Barang**.
2. Klik **Template CSV** dan isi data dengan header berikut:

```csv
kode_barang,nama_barang,expired_date,qty_lot,p,l,t
BRG-001,Contoh Barang,2027-12-31,0,2,3,4
```

3. Isi qty_lot dengan 0. P berarti panjang, L lebar, T tinggi. Ketiganya mengikuti satuan konversi isi box aplikasi: contoh 2 × 3 × 4 = 24 pcs/box. Jika dimensi belum tersedia, gunakan 0 dan operator hanya dapat memasukkan pcs.
4. Gunakan tanggal YYYY-MM-DD atau DD/MM/YYYY, lalu simpan CSV UTF-8 (koma/titik koma/tab). Maksimal 5 MB atau 20.000 baris. Kode barang maksimal 50 karakter agar sesuai dengan tabel input opname; nama barang maksimal 255 karakter. Jangan mengubah kode barang dengan nol awal menjadi angka di Excel.
5. Pilih file dan klik **Impor CSV**. Kesalahan menampilkan nomor baris; perbaiki lalu impor ulang. CSV yang gagal validasi tidak ditulis ke database.
6. Kode barang + expired date yang sudah tersedia diperbarui. Expired date baru menjadi baris baru. Baris yang tidak disertakan tetap tersimpan. Hindari pasangan kode/tanggal berulang dalam satu file.
7. Gunakan pencarian untuk melihat data. **Export Excel** mengunduh XLSX berisi seluruh hasil pencarian, bukan hanya halaman aktif. Kosongkan pencarian untuk ekspor semua data.

## Operator input manual

1. Buka `stockopname/input`, pilih **Input Manual**.
2. Cari nama atau kode barang. Nama yang sama dari Master Opname dan Master Qty 0 disajikan satu kali; Anda tidak perlu memilih sumber secara terpisah.
3. Pilih expired date dari gabungan kedua master. Tanggal yang sama hanya tampil satu kali dan diurutkan dari yang paling awal. Isi hasil hitung fisik box/pcs. Saldo master 0 tidak membatasi hasil fisik yang dicatat.
4. Simpan. Data langsung masuk hasil opname melalui alur manual biasa, dengan tim/wilayah akun operator. Dimensi dan kode barang mengikuti pasangan nama/tanggal yang dipilih. Jika pasangan tersedia di kedua sumber, Master Opname diprioritaskan. Muat ulang halaman input setelah pembaruan agar selector menggunakan data gabungan.

Jika belum ada pilihan barang/tanggal, minta Superadmin mengimpor data yang benar. Jika muncul pesan tabel belum tersedia, administrator instalasi perlu menjalankan migrasi `20261215_master_opname_qty_zero.sql`.

## Operator / supervisor Opname Request

1. Muat ulang `stockopname/input`, lalu pilih **Opname Request**.
2. Cari nama atau kode barang. Pilihan menampilkan **nama barang saja**, digabung dari Master Opname dan Master Qty 0. Nama yang sama hanya tampil satu kali.
3. Pilih **Expired Date** dari gabungan Master Opname dan Master Qty 0. Tanggal yang sama tampil satu kali dan diurutkan dari yang paling awal. Jika belum tersedia, pilih **Input tanggal baru** lalu isi tanggal dengan format DD/MM/YYYY. Isi hasil hitung box/pcs. Nomor lot tidak perlu diisi; sistem menyimpannya otomatis sebagai `0`.
4. Simpan untuk masuk antrean **Request Master Item**. Untuk tanggal master, kode dan dimensi mengikuti pasangan nama/tanggal yang dipilih, dengan prioritas Master Opname bila pasangan tersedia di kedua sumber. Untuk tanggal baru, kode dan dimensi mengikuti baris perwakilan nama, dengan prioritas Master Opname. Pencarian kode tetap didukung meskipun kode tidak ditampilkan pada pilihan.
