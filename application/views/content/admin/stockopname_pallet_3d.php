<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<link rel="stylesheet" href="<?= base_url('assets/css/stockopname-pallet-3d.css') ?>">
<section class="so-pallet" id="soPallet" aria-labelledby="soPalletTitle">
    <div class="so-pallet-heading">
        <div><span class="so-pallet-eyebrow">SIMULASI PENYIMPANAN</span><h2 id="soPalletTitle">Visualisasi Palet 3D</h2><p>Atur jumlah box. Lihat susunannya dari setiap sisi.</p></div>
        <span class="so-pallet-badge"><i class="fas fa-cube" aria-hidden="true"></i> Tampilan interaktif 360°</span>
    </div>
    <div class="so-pallet-layout">
        <div class="so-pallet-controls">
            <span class="so-pallet-step">01 / KONFIGURASI</span>
            <label for="soPalletQuantity">Jumlah box per palet</label>
            <div class="so-pallet-number"><input id="soPalletQuantity" type="number" min="1" max="500" step="1" value="30" inputmode="numeric" aria-describedby="soPalletHelp soPalletError"><span>box / palet</span></div>
            <p id="soPalletHelp">1–500 box. Gambar diperbarui saat angka diubah.</p>
            <p id="soPalletError" class="so-pallet-error" role="alert" hidden></p>
            <div class="so-pallet-presets" aria-label="Pilihan jumlah box">
                <button type="button" data-pallet-quantity="5" aria-pressed="false">5 box</button>
                <button type="button" data-pallet-quantity="30" aria-pressed="true">30 box</button>
                <button type="button" data-pallet-quantity="60" aria-pressed="false">60 box</button>
            </div>
            <div class="so-pallet-summary" aria-live="polite" aria-atomic="true"><div><span>Total box</span><strong id="soPalletTotal">30</strong></div><div><span>Jumlah lapisan</span><strong id="soPalletLayers">2</strong></div><div><span>Kapasitas per lapisan</span><strong>15 box</strong></div></div>
            <p class="so-pallet-note"><i class="fas fa-info-circle" aria-hidden="true"></i> Simulasi 1 palet dengan susunan 5 × 3 box per lapisan. Ukuran ilustratif; konfigurasi ini tidak mengubah stok barang.</p>
        </div>
        <div class="so-pallet-preview">
            <div class="so-pallet-toolbar"><span>PREVIEW / 1 PALET</span><div><button type="button" id="soPalletRotate" aria-pressed="false" disabled><i class="fas fa-sync-alt" aria-hidden="true"></i> Putar otomatis</button><button type="button" id="soPalletReset" disabled><i class="fas fa-expand" aria-hidden="true"></i> Reset tampilan</button></div></div>
            <div id="soPalletViewport" class="so-pallet-viewport" role="region" aria-label="Model 3D box di atas palet"><p id="soPalletStatus" role="status">Memuat tampilan 3D…</p></div>
            <div class="so-pallet-hint">Geser untuk rotasi 360° · Scroll / cubit untuk zoom · Tombol panah untuk rotasi</div>
        </div>
    </div>
</section>
<script type="module">
import(<?= json_encode(base_url('assets/js/stockopname-pallet-3d.js')) ?>).catch(function () {
    document.getElementById('soPalletStatus').textContent = 'Tampilan 3D gagal dimuat. Muat ulang halaman atau periksa dukungan WebGL browser.';
});
</script>
<noscript><p class="alert alert-info">Aktifkan JavaScript untuk menggunakan visualisasi palet 3D.</p></noscript>
