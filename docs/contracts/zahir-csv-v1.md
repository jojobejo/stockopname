# Kontrak referensi CSV Zahir v1

Kontrak aktif menggantikan kontrak upload JSON/snapshot sebelumnya berdasarkan persetujuan pengguna. Exporter tidak perlu menambah metadata teknis untuk importer ini.

CSV UTF-8 dengan atau tanpa BOM, delimiter koma, quoting CSV standar. Header lampiran tepat:

```csv
kode_barang,nama_barang,expired_date,qty_lot,p,l,t,dimensi
```

Perubahan 26 Desember 2026: P/L/T/dimensi kini diimpor. Header empat kolom inti atau tujuh kolom tanpa dimensi juga diterima, dengan jumlah kolom setiap baris sama seperti header. Setiap row menyimpan kode asli sebelum grouping; qty nol/negatif tetap disertakan. Seluruh file dianggap pengganti lengkap untuk pasangan source_instance/scope konfigurasi setelah admin mengirim formulir impor.

- kode_barang: teks ASCII nonkosong maksimal25karakter sesuai master VARCHAR25; huruf/angka/spasi/_/./:/slash/- diperbolehkan. Matching TRIM+collation master; kode sumber asli tetap disimpan. Tidak memotong kode atau mencocokkan hanya nama.
- nama_barang: UTF-8 nonkosong maksimal65535byte, tanpa karakter kontrol; nama sumber dipertahankan, nama normalized membersihkan * dan spasi.
- expired_date: YYYY-MM-DD yang sah, minimal1000-01-01. Kosong/null/invalid menahan seluruh impor.
- qty_lot: teks desimal bertitik, bertanda minus opsional, tanpa eksponen/pemisah ribuan; maksimal18digit bulat dan6pecahan. DECIMAL24,6 signed menampung domain tersebut tanpa pembulatan. BCMath menjaga agregat eksak lintas kode.
- p,l,t: opsional sebagai satu set lengkap. Jika diisi, masing-masing bilangan bulat 0–2147483647; pecahan, negatif, teks, dan set parsial ditolak. Jika seluruh ukuran kosong/kolom tidak ada, ukuran master existing dipertahankan; master baru memakai default 0.
- dimensi: jika diisi harus sama dengan `p × l × t`. Jika kosong atau kolomnya tidak ada tetapi P/L/T lengkap, dihitung otomatis. Produk tidak boleh melampaui 2147483647. Angka 0 eksplisit merupakan pembaruan ukuran, berbeda dari sel kosong.
- Ukuran yang diisi untuk satu kode wajib konsisten pada semua expired dalam file. Satu baris dengan ukuran lengkap dan baris lain dengan ukuran kosong untuk kode yang sama diperbolehkan; ukuran lengkap yang dipakai untuk master.

Grain: kode sumber setelah trim/case + expired per batch. Duplikat grain ambigu ditolak, tidak dijumlahkan importer. Nama berbeda antar expired satu kode ditolak. Exporter harus menyelesaikan grain internal LOT terlebih dahulu. Kelompok katalog nama normalized+expired menjumlahkan lintas kode, total positif saja, kode positif prioritas Q lalu alfabetis. Ukuran yang diimpor memperbarui master lokal dan direkam di baris snapshot untuk audit. Ukuran runtime tetap dibaca dari master lokal agar edit ukuran setelah impor tetap berlaku; jangan memakai snapshot lama untuk menimpa edit tersebut.

Maksimum5MiB/10000rows, full kosong ditolak. File row error membatalkan aktivasi. JSON dan SQL dump tidak diterima. UUID batch/checksum/nama file/waktu upload/actor dibuat aplikasi. Tidak ada waktu ekspor sumber di CSV; imported_at adalah waktu impor, exported_at/epoch NULL. Checksum adalah kesamaan bytes, bukan autentikasi/kebaruan/kelengkapan. Pengiriman identik aktif no-op; replay historis yang sudah dikenal ditahan. Kelengkapan dan umur file yang belum pernah diterima memerlukan verifikasi operator.

Contoh sintetis di zahir-csv-v1.example.csv mencakup ukuran lengkap, dimensi otomatis, dan ukuran kosong. Bukan data bisnis atau hasil hitung fisik. File identik yang sudah aktif tetap no-op; untuk file tujuh kolom yang dahulu diimpor saat ukuran masih diabaikan, ekspor ulang dengan delapan kolom dan dimensi agar diproses sebagai file baru.
