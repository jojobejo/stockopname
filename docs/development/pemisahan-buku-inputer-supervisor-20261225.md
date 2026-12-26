# Pemisahan buku Inputer dan Supervisor

Tanggal: 25 Desember 2026.

## Hasil

Empat berkas final di `docs/usage/panduan-mobile/`:

- `Panduan_Mobile_Inputer.docx` dan `.pdf`: 10 halaman.
- `Panduan_Mobile_Supervisor.docx` dan `.pdf`: 11 halaman.

Pemisahan menggunakan materi dari buku gabungan yang telah ditinjau. Gambar mobile dan penanda merah dipertahankan, dengan enam gambar pada masing-masing buku. Pembuka, judul, header, petunjuk halaman, login, penanganan kendala dan pengecekan akhir disesuaikan untuk tiap peran, sehingga masing-masing buku dapat dipakai sendiri.

Buku Inputer menyertakan 30 akun inputer pada 15 wilayah dan username supervisor penanggung jawab. Buku Supervisor menyertakan daftar inputer untuk koordinasi serta delapan akun supervisor dengan password/cakupan terbaru. Supervisor1 mencakup 1-4, supervisor2 5-7, supervisor3 8-10, supervisor4 11-13, supervisor7 14-15; supervisor5-6 tidak ditugaskan dan akun supervisor umum tetap 1-15. Username nila14, ahmad14, anam15 dan lia15 dipertahankan.

## Sumber dan proses

- `scratch/user-guide/split_guides.py` menggunakan fungsi format dan isi bab terpilih dari `scratch/user-guide/build_guide.py`; tidak menjalankan pembangunan ulang buku gabungan.
- Gambar dari `docs/usage/panduan-mobile/images/` digunakan kembali.
- Daftar `docs/usage/akun-checker-20261216.csv` dicocokkan dengan snapshot akun yang diperbarui melalui pembacaan database lokal. Snapshot berada di folder backup privat di luar web root.
- Word disusun dengan python-docx dan diekspor ke PDF menggunakan Microsoft Word yang terpasang. PDF dirender dengan Poppler untuk pemeriksaan seluruh halaman, tabel, gambar dan nomor halaman.
- Versi gabungan dipertahankan; README menjadikan dua buku terpisah sebagai keluaran utama.

## Validasi

- PDF Inputer tepat 10 halaman dan PDF Supervisor tepat 11 halaman; nomor halaman pada pembuka cocok dengan hasil render.
- Kedua DOCX masing-masing memiliki enam gambar tertanam, sesuai peran.
- Seluruh 30 username inputer tersedia di kedua buku. Username lama ahmad_w14, anam_w15 dan lia_w15 tidak tersisa dalam teks keluaran.
- Tabel delapan akun supervisor mencantumkan cakupan dan password terbaru yang sudah diverifikasi dari database lokal.
- Seluruh 21 halaman PDF diperiksa secara visual menggunakan hasil render Poppler. Pemeriksaan PDF tidak mengklaim pengujian kamera fisik ponsel.

Tidak ada perubahan kode fitur, transaksi, akun, password atau skema database pada pekerjaan pemisahan ini. Dokumentasi database untuk perubahan akun sebelumnya tetap terpisah pada `docs/database/revisi-cakupan-dan-username-20261225.md`.
