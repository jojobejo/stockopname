# HTTPS lokal dan pemasangan PWA di HP

Alamat aplikasi: **https://10.10.10.26/stockopname/**.

## Langkah awal

Untuk membuka halaman persiapan melalui kamera HP, pindai [QR persiapan HTTPS](../../assets/pwa/qr-persiapan-https.png). HP harus terhubung ke jaringan kantor. QR membuka halaman panduan; pemasangan sertifikat tetap dilakukan sendiri melalui pengaturan perangkat.

1. Hubungkan HP ke Wi-Fi kantor yang dapat menjangkau server `10.10.10.26`.
2. Buka **http://10.10.10.26/stockopname/pwa-setup.html**. Halaman ini dapat dibuka melalui HTTP untuk persiapan pertama.
3. Unduh sertifikat CA lokal dari tombol pada halaman tersebut. Pastikan alamat server benar dan cocokkan fingerprint dengan administrator. Sertifikat CA menambahkan kepercayaan perangkat kepada CA lokal kantor.

## Android

1. Buka **Setelan → Keamanan & privasi → Setelan keamanan lainnya → Enkripsi & kredensial → Instal sertifikat → Sertifikat CA**. Nama menu berbeda antar merek/versi; cari “sertifikat CA”.
2. Pilih `karisma-local-root-ca.crt` yang diunduh. Pilih jenis **CA**, bukan sertifikat Wi-Fi. Konfirmasi PIN bila diminta.
3. Tutup lalu buka kembali Chrome. Kunjungi **https://10.10.10.26/stockopname/** dan pastikan tidak ada peringatan sertifikat.
4. Tekan **Pasang aplikasi di perangkat** pada login/sidebar atau menu **Instal aplikasi** di Chrome.

## iPhone/iPad

1. Unduh CA melalui Safari. Buka **Pengaturan → Profil Diunduh**, atau **Umum → VPN & Manajemen Perangkat**, lalu instal profil sertifikat.
2. Buka **Pengaturan → Umum → Mengenai → Pengaturan Kepercayaan Sertifikat**.
3. Aktifkan kepercayaan penuh untuk **KarismaERP Local Development CA 2026**. Pemasangan profil saja belum mengaktifkan kepercayaan SSL.
4. Buka **https://10.10.10.26/stockopname/** melalui Safari, pastikan tidak ada peringatan, lalu pilih **Bagikan → Tambahkan ke Layar Utama**.

## Jika belum berhasil

- Halaman HTTP juga tidak dapat dibuka: periksa koneksi jaringan kantor, guest Wi-Fi/client isolation, IP server, firewall, dan status Apache. Hubungi administrator jaringan bila diperlukan.
- HTTPS masih memperingatkan sertifikat: pastikan CA dipasang pada profil pengguna HP yang digunakan, tanggal HP benar, alamat persis sesuai di atas, dan kepercayaan penuh aktif pada iOS. Jangan hanya memilih “lanjutkan” pada peringatan; PWA memerlukan HTTPS yang dipercaya.
- HP dikelola kantor dan melarang CA manual: administrator perlu memasang sertifikat melalui pengelolaan perangkat.
- IP berubah: administrator perlu menstabilkan IP/reservasi DHCP serta memperbarui sertifikat jika IP berbeda.
- Instalasi belum muncul: buka ulang browser setelah CA dipasang, pastikan HTTPS tanpa peringatan, lalu gunakan browser yang mendukung pemasangan. Lihat juga `pwa-stockopname.md`.

Data stok tetap memerlukan koneksi ke server. Pemasangan ikon tidak mengaktifkan pencatatan offline.

Referensi resmi: [Google Android](https://support.google.com/pixelphone/answer/2844832?hl=en), [Apple: kepercayaan sertifikat](https://support.apple.com/en-us/102390).
