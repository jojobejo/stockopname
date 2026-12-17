# HTTPS jaringan lokal untuk PWA — 16 Desember 2026

## Hasil pemeriksaan dan keputusan

Apache XAMPP sudah menyediakan HTTPS port 443 pada semua interface. Modul SSL dan socache aktif, `conf/extra/httpd-ssl.conf` sudah di-include, serta sertifikat yang aktif sudah mencakup IP jaringan komputer ini. Konfigurasi SSL Apache dan sertifikat server dipertahankan; tidak diperlukan penerbitan CA baru atau restart Apache.

URL aplikasi: **https://10.10.10.26/stockopname/**.

Konfigurasi server yang diverifikasi:

- Apache: `C:/xampp/apache/conf/httpd.conf` dan `C:/xampp/apache/conf/extra/httpd-ssl.conf`.
- Document root: `C:/xampp/htdocs`; listener HTTPS: `443`.
- Sertifikat server: `C:/xampp/apache/conf/ssl.crt/server.crt`.
- Private key server: `C:/xampp/apache/conf/ssl.key/server.key`, tetap di luar document root.
- CA publik: `C:/xampp/apache/conf/ssl.crt/karisma-local-root-ca.crt`.
- SAN sertifikat server: `localhost`, `127.0.0.1`, `10.10.10.26`.
- Masa berlaku sertifikat server: 24 Oktober 2026 sampai 26 Januari 2029, UTC.
- CA: `KarismaERP Local Development CA 2026`, berlaku sampai 21 Oktober 2036, UTC.
- SHA-256 CA: `A9:1C:86:72:27:6C:2A:E5:CD:C3:EF:DF:7F:6E:A3:5E:97:A1:F3:89:C5:69:35:DB:A4:79:F0:EC:D4:D4:FC:66`.

CA tersebut sudah ada pada trust store Windows CurrentUser. Kepercayaan di komputer server tidak otomatis berlaku di HP.

## Perubahan aplikasi/deployment

1. `pwa-setup.html` menyediakan panduan Android/iOS, unduhan CA publik, identitas CA untuk verifikasi, dan tautan menuju aplikasi HTTPS pada host yang sedang dibuka.
2. CA publik diekspor ke format DER di `assets/pwa/certificates/karisma-local-root-ca.crt`, agar dapat diimpor melalui pengaturan sertifikat HP. Berkas ini bukan private key dan tidak berisi private key.
3. `.htaccess` menambahkan MIME `application/x-x509-ca-cert` untuk `.crt`.
4. `.gitignore` mengecualikan folder ekspor sertifikat karena isinya bergantung pada server deployment. Tidak ada private key yang disalin ke aplikasi atau Git.

Halaman persiapan dapat dibuka melalui HTTP untuk memasang CA pertama kali:

`http://10.10.10.26/stockopname/pwa-setup.html`

Pastikan unduhan berasal dari server kantor yang benar; cocokkan fingerprint melalui administrator/saluran tepercaya. Setelah CA dipercaya, gunakan HTTPS tanpa mengabaikan peringatan browser. CA lokal merupakan pemberian kepercayaan kepada penerbit sertifikat tersebut, sehingga hanya dipasang pada perangkat yang memang digunakan untuk lingkungan kantor.

## Menyiapkan ulang berkas publik setelah deploy

Jalankan PowerShell pada server yang menggunakan CA yang sama:

```powershell
New-Item -ItemType Directory -Force -Path 'C:\xampp\htdocs\stockopname\assets\pwa\certificates' | Out-Null
& 'C:\xampp\apache\bin\openssl.exe' x509 -in 'C:\xampp\apache\conf\ssl.crt\karisma-local-root-ca.crt' -outform DER -out 'C:\xampp\htdocs\stockopname\assets\pwa\certificates\karisma-local-root-ca.crt'
```

Jika sertifikat/CA diganti, perbarui fingerprint pada halaman persiapan dan dokumentasi, lalu distribusikan ulang CA ke perangkat. Jangan menyalin private key ke folder publik.

## Jaringan dan pemeliharaan

- Interface Ethernet saat verifikasi: `10.10.10.26/21`, diperoleh melalui DHCP. Jadwalkan reservasi DHCP untuk komputer ini pada router/DHCP server agar alamat tetap. Router tidak diubah dalam pekerjaan ini.
- Profil jaringan Windows saat verifikasi: `DomainAuthenticated`; firewall profil Domain sudah nonaktif sebelum pekerjaan. Profil Private/Public aktif. Tidak ada perubahan firewall atau pembukaan port internet dalam pekerjaan ini.
- Akses lokal ke port 443 berhasil. Akses dari HP perlu jaringan/routing yang dapat mencapai server; guest Wi-Fi atau client isolation dapat memblokirnya. Bila jaringan berubah dan firewall memblokir, administrator dapat menambahkan aturan inbound TCP 443 untuk program Apache dari subnet kantor yang diperlukan tanpa mematikan firewall.
- Bila IP server berubah, URL perlu disesuaikan dan sertifikat harus diterbitkan ulang dengan SAN IP baru; penambahan DNS lokal juga membutuhkan SAN nama DNS yang benar. Belum ada perubahan DNS/router.
- SSO yang mengarah ke layanan lain mengikuti konfigurasi autentikasi yang sudah ada. Alur login lintas layanan tidak diuji ulang pada pekerjaan HTTPS ini.

## Verifikasi aktual

- `httpd.exe -t`: `Syntax OK`.
- `openssl verify -CAfile ...karisma-local-root-ca.crt ...server.crt`: `OK`.
- HTTPS Node `https.get` dengan CA eksplisit dan validasi sertifikat/hostname aktif: login, manifest, service worker, halaman offline, halaman persiapan, dan unduhan CA semuanya HTTP 200; `socket.authorized === true`. Tidak menggunakan mode pengabaian sertifikat.
- MIME manifest, JavaScript worker, dan sertifikat CA sesuai. HTML login HTTPS tidak memiliki atribut `src`/`href` absolut dengan skema HTTP pada pemeriksaan awal.
- SHA-256 CA hasil unduhan dicocokkan dengan berkas CA sumber server.
- Curl Windows Schannel pada pengaturan default gagal memeriksa revokasi CA lokal (`CRYPT_E_NO_REVOCATION_CHECK`/status revokasi tidak diketahui). Verifikasi TLS dilakukan dengan Node/OpenSSL yang memvalidasi rantai CA dan SAN; konfigurasi pemeriksaan revokasi Windows tidak diubah.
- Belum ada HP yang terhubung untuk pengujian langsung: pemasangan CA, akses dari jaringan Wi-Fi, dan instalasi PWA perlu dilakukan pada perangkat tujuan. Tidak dapat dilakukan dari filesystem server.

Panduan pengguna: `docs/usage/https-lan-pwa.md`. Catatan database terpisah: `docs/database/https-lan-pwa-20261216.md`.
