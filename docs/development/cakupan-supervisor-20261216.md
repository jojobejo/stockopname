# Cakupan supervisor lokasi baru

Tanggal: 16 Desember 2026.

Penyesuaian data supervisor melanjutkan konfigurasi 15 lokasi dan 30 akun checker. Tidak diperlukan perubahan kode aplikasi: `C_Stockopname::supervisor_profile_and_wilayah_ids()` sudah membaca `wilayah_id` profil karyawan langsung dari database ketika halaman/API supervisi dipanggil.

Supervisor1–5 mempertahankan area sebelumnya. Diana (`supervisor6`) kini hanya mencakup Gudang B wilayah 13. `supervisor7` mencakup Barang Promosi wilayah 14 dan Barang Rusak, Sparepart, Sampel, Gudang C wilayah 15. Admin Supervisor (`supervisor`) mencakup 1–15.

Penggunaan: buka kembali/muat ulang halaman **Supervisi Opname** untuk memperbarui pilihan lokasi dan cakupan request/hasil. Lokasi lama 16–17 tidak lagi menjadi pilihan dalam cakupan supervisor tersebut. Username dan password tetap.

Detail SQL, backup dan pemulihan dipisahkan pada `docs/database/cakupan-supervisor-20261216.md`. Verifikasi `tests/supervisor_wilayah_test.php` memakai profil dari database melalui model dan metode controller sebenarnya, serta memeriksa cakupan lengkap 1–15 tanpa tumpang tindih antar-supervisor area.
