# Dokumentasi Penggunaan & SOP Modul Stock Opname KARISMA ERP

Dokumen ini merupakan panduan penggunaan aplikasi dan Standar Operasional Prosedur (SOP) untuk pelaksanaan **Stock Opname** pada **KARISMA ERP**. Seluruh penjelasan disusun menggunakan bahasa operasional sehari-hari agar mudah dipahami oleh seluruh tim.

* **File Microsoft Word (Dapat Diedit)**: [SOP_dan_Panduan_Stockopname_KARISMA.docx](file:///c:/xampp/htdocs/stockopname/docs/usage/SOP_dan_Panduan_Stockopname_KARISMA.docx)
* **File Microsoft Excel (Dapat Diedit)**: [SOP_dan_Panduan_Stockopname_KARISMA.xlsx](file:///c:/xampp/htdocs/stockopname/docs/usage/SOP_dan_Panduan_Stockopname_KARISMA.xlsx)

---

## 1. Daftar Peran Pengguna & Hak Akses Menu

| No | Nama Menu / Fitur | Fungsi Utama | Superadmin | Admin Stock Opname | Admin SO Logistik | Supervisor | Inputer |
| :-: | :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| 1 | **Halaman Awal Setelah Login** | Tampilan pertama saat berhasil masuk aplikasi | Dashboard Stock Opname | Dashboard Stock Opname | Dashboard Stock Opname | Menu Supervisi Opname | Menu Input Opname |
| 2 | **Manajemen Pengguna & Akses** | Mengelola akun petugas, pembagian Tim (Tim 1/2), dan Wilayah Gudang | Bisa Akses Penuh | Tidak Bisa Akses | Tidak Bisa Akses | Tidak Bisa Akses | Tidak Bisa Akses |
| 3 | **Dashboard Stock Opname** | Melihat ringkasan progres persentase opname, selisih, dan grafik hasil | Bisa Akses | Bisa Akses | Bisa Akses | Tidak Bisa Akses | Tidak Bisa Akses |
| 4 | **Monitoring & Export Laporan Excel** | Memantau hasil Tim 1 vs Tim 2, aktivitas wilayah, dan unduh laporan Excel | Bisa Akses | Bisa Akses | Bisa Akses | Tidak Bisa Akses | Tidak Bisa Akses |
| 5 | **Persetujuan (Afirmasi) Request & Manual Input** | Menyetujui barang baru/lot baru dan input manual dari petugas lapangan | Bisa Akses | Bisa Akses | Bisa Akses | Hanya Lihat Wilayahnya | Tidak Bisa Akses |
| 6 | **Detail Input Opname (Edit, Adjustment, Recycle Bin)** | Mengoreksi jumlah hasil hitung tim, menambah penyesuaian, atau memulihkan data terhapus | Bisa Akses | Bisa Akses | Bisa Akses | Tidak Bisa Akses | Tidak Bisa Akses |
| 7 | **Data Master Opname (Stok Buku)** | Mengelola saldo stok buku pembanding, upload CSV stok buku, dan sinkronisasi | Bisa Akses Penuh (+Upload IT & Hapus Semua) | Bisa Akses (Upload Master & Edit) | Tidak Bisa Akses (Disembunyikan) | Tidak Bisa Akses | Tidak Bisa Akses |
| 8 | **Data Master Barang (Katalog & Cetak QR Code)** | Mengelola katalog barang Zahir, membuat QR Code, dan mengatur antrian cetak label | Bisa Akses Penuh (+Hapus & Buat Ulang QR) | Disembunyikan di Menu Utama | Bisa Akses (Buat QR & Cetak Label) | Tidak Bisa Akses | Tidak Bisa Akses |
| 9 | **Master Barang Lokal (Ukuran Kemasan P x L x T)** | Mengelola daftar barang lokal dan ukuran isi per box (`Panjang x Lebar x Tinggi`) | Bisa Akses | Bisa Akses | Bisa Akses | Tidak Bisa Akses | Tidak Bisa Akses |
| 10 | **Barang Pending** | Mencatat dan memetakan barang faktur/DO yang masih tertahan di gudang | Bisa Akses | Bisa Akses | Bisa Akses | Tidak Bisa Akses | Tidak Bisa Akses |
| 11 | **Input Opname (HP / Mobile)** | Menginput hasil hitung fisik barang melalui Scan QR, Input Manual, atau Request | Bisa Akses | Bisa Akses | Bisa Akses | Dialihkan ke Supervisi | Akses Utama |
| 12 | **Histori Input Opname** | Melihat riwayat barang yang sudah diinput sendiri dan menghapus jika salah ketik | Bisa Akses | Bisa Akses | Bisa Akses | Tidak Bisa Akses | Akses Utama |
| 13 | **Supervisi Opname & Tracking Wilayah** | Mengecek sampel QR barang di rak dan memantau kecocokan Tim 1 vs Tim 2 per wilayah | Bisa Akses | Bisa Akses | Bisa Akses | Akses Utama | Tidak Bisa Akses |

---

## 2. Panduan Penggunaan Berdasarkan Peran Pengguna

### 2.1 Superadmin
* **Tugas Utama**: Mengelola penuh seluruh menu aplikasi, mengatur akun petugas, mengelola Stok Buku serta Katalog QR Code, dan memantau hasil akhir opname.
* **Menu yang Diakses**: Master User, Dashboard Stock Opname, Monitoring, Master Opname & Master Barang, Barang Pending, Input Opname, dan Supervisi Opname.
* **Cara Penggunaan**:
  1. **Pengaturan Petugas**: Buka menu **Master User -> User Management**. Pastikan setiap petugas hitung fisik (*Inputer*) sudah diatur masuk ke **Tim 1** atau **Tim 2** serta memiliki **Wilayah Gudang** yang sesuai.
  2. **Kelola Stok Buku & QR Code**: Buka menu **Master Opname & Barang**. Gunakan tab **Data Master Opname** untuk mengunggah file CSV stok buku (termasuk fitur khusus *Upload Master Opname IT* dan *Hapus Semua Data*) dan tab **Data Master Barang** untuk mengelola katalog barang serta mencetak, menghapus, atau membuat ulang (*Generate Ulang*) QR Code.
  3. **Monitoring & Laporan Akhir**: Buka menu **Monitoring** untuk memantau persentase penyelesaian, menyetujui *Request Opname*, memeriksa selisih di *Detail Input Opname*, dan mengunduh 5 jenis laporan Excel hasil akhir.

### 2.2 Admin Stock Opname
* **Tugas Utama**: Menyiapkan data Stok Buku (*Master Opname*), memetakan Barang Pending, menyetujui (*Afirmasi*) pengajuan petugas lapangan, dan mengoreksi selisih hasil opname.
* **Menu yang Diakses**: Dashboard, Monitoring Opname, Master Opname (Stok Buku), Barang Pending, dan Input Opname.
* **Cara Penggunaan**:
  1. **Menyiapkan Stok Buku**: Buka menu **Master Opname**, klik **Download Template CSV**, unggah data stok buku melalui tombol **Upload Master Opname**, lalu klik tombol **Sinkronkan dengan Master Barang**.
  2. **Menyiapkan Barang Pending**: Buka menu **Barang Pending**. Masukkan data faktur/DO barang yang belum keluar gudang dan pastikan seluruh baris berstatus **Masuk pembanding**.
  3. **Menyetujui Request & Input Manual**: Pada halaman **Monitoring Opname**, klik **Request Opname** dan **Manual Opname**. Periksa pengajuan dari petugas lapangan lalu klik tombol **Afirmasi** agar masuk ke hasil hitungan resmi.
  4. **Rekonsiliasi & Koreksi Selisih**: Pada tabel **Monitoring**, klik tombol **Detail (ikon mata)** pada barang yang masih berstatus `Re-Check` untuk memeriksa rincian input Tim 1 dan Tim 2, mengedit jumlah, atau menambah penyesuaian (*Adjustment*).

### 2.3 Admin Stock Opname Logistik
* **Tugas Utama**: Menyiapkan label QR Code Kartu Stock di gudang, memperbarui katalog barang dari Zahir, serta mencatat Barang Pending.
* **Menu yang Diakses**: Dashboard, Monitoring Opname, Master Barang (Katalog QR), Barang Pending, dan Input Opname. *(Tab Stok Buku disembunyikan demi keamanan data).*
* **Cara Penggunaan**:
  1. **Perbarui Katalog & Buat QR**: Buka menu **Master Barang**. Klik **Impor CSV** jika ingin memperbarui daftar barang dan tanggal kedaluwarsa dari Zahir, lalu klik **Generate All QR Code** untuk menerbitkan kode QR. Jika ada gambar QR yang hilang, klik **Reassign All QR Hilang**.
  2. **Menyusun Antrian Cetak Label**: Centang kotak di sebelah kiri barang yang berstatus **QR Siap**, lalu klik tombol **Masukkan Antrian**.
  3. **Mengatur Jumlah Lembar & Cetak**: Pada kartu **Antrian Cetak** di panel sebelah kanan, atur jumlah lembar salinan (*copies*) per barang menggunakan tombol `[-]` atau `[+]`, lalu klik **Cetak Antrian** untuk mencetak Kartu Stock pada kertas A4.

### 2.4 Supervisor Stock Opname
* **Tugas Utama**: Mengawasi pelaksanaan penghitungan fisik di wilayah gudang yang ditugaskan, melakukan pengecekan sampel barang di rak, dan memantau kecocokan hasil Tim 1 vs Tim 2 di wilayahnya.
* **Menu yang Diakses**: Supervisi Opname dan Tracking Inputer Wilayah.
* **Cara Penggunaan**:
  1. **Cek Label QR & Barang di Rak**: Pada halaman **Supervisi Opname**, klik tombol **Scan (Buka Scan)** untuk memindai QR Kartu Stock di rak, atau pilih **Input Manual** untuk memeriksa apakah Nama Barang, Expired Date, dan isi per box (*Dimensi*) sudah sesuai.
  2. **Pantau Kecocokan Tim 1 vs Tim 2**: Klik menu **Tracking Inputer**. Pilih wilayah supervisi Anda dan ubah filter status menjadi **`RE-CHECK`** untuk melihat barang mana saja yang jumlahnya belum sama antara Tim 1 dan Tim 2, lalu arahkan tim di lokasi untuk menghitung ulang fisik barang tersebut.

### 2.5 Stock Opname Inputer (Petugas Hitung Lapangan)
* **Tugas Utama**: Menghitung jumlah fisik barang (Box dan Pcs Lepas) di lokasi gudang dan memasukkan hasilnya melalui HP/perangkat *mobile*.
* **Menu yang Diakses**: Input Opname dan Histori Input.
* **Cara Penggunaan**:
  1. **Cek Profil Tim & Wilayah**: Pastikan Nama, Tim (`Tim 1` atau `Tim 2`), dan `Wilayah` yang tampil di bagian atas layar sudah sesuai dengan jadwal penugasan.
  2. **Pilih Cara Input**:
     - Gunakan tombol **Scan** untuk memindai QR Kartu Stock pada palet/rak.
     - Jika label QR rusak/tidak terbaca kamera, gunakan tombol **Input Manual**, lalu cari Nama Barang dan pilih Expired Date.
     - Jika tanggal kedaluwarsa atau nomor lot barang belum ada di pilihan aplikasi, gunakan tombol kuning **Opname Request**, pilih Nama Barang, lalu ketik Nomor Lot dan Expired Date (`tanggal/bulan/tahun`).
  3. **Isi Jumlah & Simpan**: Masukkan jumlah karton utuh di kolom **Qty Box** dan jumlah eceran di kolom **Qty Pcs Lepas**. Periksa angka **Total**, lalu klik tombol hijau **Input Opname**.
  4. **Hapus Jika Salah Ketik**: Jika salah mengetik angka, klik tombol **Histori Input** di bagian atas, cari nama barang tersebut, klik **Hapus**, lalu lakukan input ulang dengan angka yang benar.

---

## 3. Standar Operasional Prosedur (SOP) Stock Opname

> [!IMPORTANT]
> **Aturan Dasar Perhitungan Opname:**
> 1. **Rumus Total Barang (PCS)**: $\text{Total} = (\text{Jumlah Box} \times \text{Isi per Box / Dimensi}) + \text{Jumlah PCS Lepas}$.
> 2. **Rumus Stok Pembanding**: $\text{Stok Sistem} = \text{Stok Buku (Master Opname)} + \text{Barang Pending}$.
> 3. **Input Berulang Akan Dijumlahkan**: Jika tim yang sama menginput barang dan tanggal kedaluwarsa yang sama lebih dari sekali, aplikasi akan **menjumlahkan** hasilnya (tidak menimpa angka lama). Jika salah ketik, **wajib hapus dulu inputan lama** sebelum menginput ulang.

---

### 3.1 SOP Modul Import Data

| No | Jenis Import Data | Pelaksana | Lokasi Menu | Syarat & Format File | Langkah-Langkah Operasional (SOP) |
| :-: | :--- | :--- | :--- | :--- | :--- |
| 1 | **Import Stok Buku (Master Opname)** | Superadmin & Admin Stock Opname | Menu **Master Opname** -> Tab **Data Master Opname** -> Panel **Upload Master Opname** | - File `.csv` (maks. 5 MB / 10.000 baris).<br>- 6 kolom wajib: `kode_barang, nama_barang, qty, qty_box, qty_pcs, expired_date`.<br>- Angka qty bulat.<br>- Format tanggal: `YYYY-MM-DD` atau `DD/MM/YYYY`. | 1. Klik **Download Template CSV**.<br>2. Isi data stok buku sesuai kolom pada template dan simpan sebagai `.csv`.<br>3. Klik **Upload Master Opname** (atau **Upload Master Opname IT** bagi Superadmin).<br>4. Pilih file CSV lalu klik **Proses Upload CSV**.<br>5. Setelah berhasil, klik **Sinkronkan dengan Master Barang**. |
| 2 | **Import Katalog Barang & Expired Date (Referensi Zahir)** | Superadmin, Admin Stock Opname, & Admin SO Logistik | Menu **Master Barang** (Tab **Data Master Barang**) -> Tombol **Impor CSV** | - File `.csv` ekspor lengkap dari Zahir (maks. 5 MB / 10.000 baris).<br>- Kolom: `kode_barang, nama_barang, expired_date, qty_lot, p, l, t`.<br>- Tanggal wajib `YYYY-MM-DD`. | 1. Siapkan file CSV ekspor lengkap dari Zahir.<br>2. Buka halaman **Master Barang**, klik tombol **Impor CSV**.<br>3. Pilih file CSV hingga muncul keterangan **siap diimpor**.<br>4. Klik **Impor sekarang** dan tunggu hingga selesai. |
| 3 | **Import Master Barang Lokal & Ukuran Box (Dimensi)** | Superadmin & Admin | Menu **Master Barang Lokal** | - File Excel `.xlsx` / `.xls` (maks. 5 MB).<br>- 5 kolom wajib: `kd_barang, nama_barang, p, l, t`.<br>- Nilai P, L, T wajib angka bulat positif. | 1. Siapkan file Excel daftar barang baru beserta ukuran P, L, dan T.<br>2. Buka halaman **Master Barang Lokal**, pilih file Excel di kanan atas.<br>3. Klik tombol **Impor Excel**. |

---

### 3.2 SOP Modul Input Opname

| No | Prosedur / Skenario Input | Pelaksana | Kondisi Penggunaan | Langkah-Langkah Operasional (SOP) | Hal Penting yang Wajib Diperhatikan |
| :-: | :--- | :--- | :--- | :--- | :--- |
| 1 | **Persiapan Sebelum Menghitung** | Inputer (Tim 1 & Tim 2) | Dilakukan setiap kali sebelum mulai menghitung barang di gudang | 1. Login menggunakan akun masing-masing.<br>2. Periksa informasi Nama, Tim (`Tim 1` / `Tim 2`), dan `Wilayah` di bagian atas layar.<br>3. Jika belum sesuai penugasan, lapor ke Admin sebelum mulai menginput. | Jangan menggunakan akun milik petugas lain karena setiap inputan mencatat nama, tim, dan wilayah dari akun yang sedang login. |
| 2 | **Input Melalui Scan QR Code (Cara Utama)** | Inputer (Tim 1 & Tim 2) | Saat barang memiliki label QR Code Kartu Stock yang dapat dipindai | 1. Klik tombol **Scan** untuk membuka kamera.<br>2. Arahkan kamera ke kode QR pada Kartu Stock di rak/palet.<br>3. Pastikan Nama Barang dan Expired Date di layar sama dengan fisik barang.<br>4. Isi **Qty Box** (karton utuh) dan **Qty Pcs Lepas** (eceran).<br>5. Periksa angka **Total**, lalu klik **Input Opname**. | - Jika stok fisik habis/kosong, tetap isi angka `0` lalu simpan sebagai tanda sudah diperiksa.<br>- Jika isi Qty Box tetapi Total tetap `0`, lapor ke Admin karena ukuran isi box (*Dimensi*) belum diisi. |
| 3 | **Input Melalui Mode Manual** | Inputer (Tim 1 & Tim 2) | Hanya jika kertas label QR rusak/buram sehingga tidak terbaca kamera | 1. Klik tombol **Input Manual**.<br>2. Cari dan pilih **Nama Barang**.<br>3. Pilih tanggal kedaluwarsa pada **Expired Date Data Master Barang**.<br>4. Isi **Qty Box** dan/atau **Qty Pcs Lepas**, periksa Total, lalu klik **Input Opname**. | Pastikan memilih Nama Barang dan Expired Date yang benar-benar sesuai dengan fisik barang. |
| 4 | **Input Melalui Opname Request** | Inputer (Tim 1 & Tim 2) | Jika ditemukan barang yang Nomor Lot atau Expired Date-nya belum ada di pilihan aplikasi | 1. Klik tombol kuning **Opname Request**.<br>2. Pilih **Nama Barang**.<br>3. Ketik **Nomor Lot** dan **Expired Date** (`dd/mm/yyyy`, contoh: `15/06/2027`).<br>4. Isi **Qty Box** dan **Qty Pcs Lepas**, lalu klik **Input Opname**. | Data *Opname Request* tidak langsung masuk hasil akhir, melainkan masuk ke daftar tunggu Admin untuk diverifikasi dan disetujui (*Afirmasi*) terlebih dahulu. |
| 5 | **Koreksi Jika Salah Input oleh Petugas** | Inputer (Tim 1 & Tim 2) | Saat petugas menyadari salah mengetik jumlah sesaat setelah menyimpan | 1. Klik tombol **Histori Input** di bagian atas.<br>2. Cari nama barang yang salah diinput.<br>3. Klik tombol merah **Hapus** dan konfirmasi.<br>4. Klik **Kembali Input** dan masukkan kembali jumlah yang benar. | **PENTING**: Jangan langsung menginput ulang tanpa menghapus inputan yang salah, karena aplikasi akan menjumlahkan kedua inputan tersebut. |

---

### 3.3 SOP Modul Edit, Koreksi, dan Manipulasi Data Lainnya

| No | Nama Aktivitas / Manipulasi Data | Pelaksana | Lokasi Menu | Langkah-Langkah Operasional (SOP) |
| :-: | :--- | :--- | :--- | :--- |
| 1 | **Edit Jumlah (Qty) Hasil Input Opname** | Superadmin, Admin Stock Opname, Admin SO Logistik | **Monitoring** -> Klik tombol **Detail (👁️)** -> **Detail Input Opname** | 1. Pada halaman Detail Input Opname, lihat panel kanan **Data Hasil Input Opname** dan pilih tab **Tim 1** atau **Tim 2**.<br>2. Cari baris inputan yang ingin diperbaiki, lalu klik tombol **Edit Qty (ikon pensil biru)**.<br>3. Ubah angka **Qty Box** dan/atau **Qty PCS** sesuai hasil pengecekan fisik terbaru.<br>4. Klik **Simpan**. Perubahan otomatis memperbarui total tim dan tercatat di panel **Log Perubahan Input Opname**. |
| 2 | **Menambah Input Penyesuaian (Adjustment) oleh Admin** | Superadmin, Admin Stock Opname, Admin SO Logistik | **Detail Input Opname** -> Panel **Data Hasil Input Opname** | 1. Klik tombol **+ Input Opname** di pojok kanan atas tabel *Data Hasil Input Opname*.<br>2. Pilih **Expired Date** barang, pilih **Tim Opname** (`Tim 1` atau `Tim 2`).<br>3. Masukkan jumlah **Qty Box** dan **Qty PCS**, lalu isi kolom **Keterangan** (misalnya: `ADJUSTMENT` atau alasan koreksi).<br>4. Klik **Simpan Input**. |
| 3 | **Mengubah Ukuran Isi Box (Dimensi) Barang** | Superadmin, Admin Stock Opname, Admin SO Logistik | **Detail Input Opname** (atau menu **Master Barang Lokal**) | 1. Pada halaman Detail Input Opname barang terkait, klik kotak informasi paling kiri bertuliskan **Kode Barang** (yang menampilkan angka *Dimensi*).<br>2. Masukkan angka **Dimensi** baru (jumlah PCS dalam 1 Box) pada jendela *Edit Data Barang*.<br>3. Klik **Simpan**. |
| 4 | **Menghapus Inputan ke Recycle Bin & Memulihkan (Repost)** | Superadmin, Admin Stock Opname, Admin SO Logistik | **Detail Input Opname** | 1. **Menghapus Inputan**: Klik tombol **Delete (ikon tempat sampah merah)** pada baris inputan di tabel *Data Hasil Input Opname*.<br>2. Data yang dihapus berpindah ke tabel **Recycle Bin Input Opname** di bagian bawah halaman dan tidak dihitung dalam stok fisik.<br>3. **Memulihkan Data (Repost)**: Klik tombol hijau **Repost (ikon panah putar)** pada tabel *Recycle Bin* untuk mengembalikan data ke hasil opname aktif. |
| 5 | **Menyetujui (Afirmasi) Request Opname & Input Manual** | Superadmin, Admin Stock Opname, Admin SO Logistik | **Monitoring** -> Panel **Input User Opname** (**Request Opname** / **Manual Opname**) | 1. Buka halaman **Monitoring**, lalu klik tombol **Request Opname** (atau **Manual Opname**).<br>2. Periksa daftar barang, tanggal kedaluwarsa, jumlah, dan nama petugas yang mengajukan.<br>3. Untuk menyetujui satu per satu, klik tombol hijau **Afirmasi** pada baris barang.<br>4. Untuk menyetujui banyak sekaligus, centang kotak di sebelah kiri baris barang lalu klik **Bulk Afirmasi Request** di bagian bawah. |
| 6 | **Input & Pemetaan Barang Pending** | Superadmin, Admin Stock Opname, Admin SO Logistik | Menu **Barang Pending** | 1. **Tambah Barang Pending**: Isi Kode Faktur, pilih Kode Barang, pilih Expired Date, isi Qty PCS dan Qty Box, lalu klik **Simpan**.<br>2. **Pemetaan Pending**: Jika ada barang pending berstatus **Perlu pemetaan admin**, klik tombol **Edit** pada baris tersebut, pilih Kode Barang dan Expired Date yang sesuai dengan Master Opname, lalu klik **Update** hingga statusnya menjadi **Masuk pembanding**. |
| 7 | **Edit & Hapus Data Stok Buku (Master Opname)** | Superadmin & Admin Stock Opname | Menu **Master Opname** -> Tab **Data Master Opname** | 1. **Edit Stok Buku Satuan**: Cari barang di tabel Data Master Opname, klik tombol **Edit (ikon pensil)**, ubah data lot/expired/qty, lalu klik **Simpan Perubahan**.<br>2. **Hapus Stok Buku Per Expired Date**: Buka *Detail Input Opname* barang tersebut, lalu klik ikon tempat sampah merah pada tabel **Stock Buku Per Expired Date** di sebelah kiri.<br>3. **Hapus Stok Buku Massal**: Pada halaman Master Opname di panel **Hapus Data Master Opname**, pilih **Hapus Data Opname Master** (atau *Hapus Data Opname IT* / *Hapus Semua Data* khusus Superadmin) dan konfirmasi penghapusan. |
| 8 | **Mengelola QR Code & Mencetak Kartu Stock** | Superadmin & Admin SO Logistik | Menu **Master Barang** (Tab **Data Master Barang**) | 1. **Buat QR Baru**: Klik **Generate QR** pada baris barang atau **Generate All QR Code** untuk seluruh barang.<br>2. **Pulihkan Gambar QR Hilang**: Klik **Reassign All QR Hilang** jika gambar QR tidak tampil.<br>3. **Buat Ulang / Hapus QR (Khusus Superadmin)**: Gunakan tombol **Hapus QR**, **Generate Ulang**, atau **Generate Ulang Semua QR**.<br>4. **Cetak Label QR**: Centang barang di tabel -> klik **Masukkan Antrian** -> atur jumlah salinan per barang di panel **Antrian Cetak** -> klik **Cetak Antrian**. |
