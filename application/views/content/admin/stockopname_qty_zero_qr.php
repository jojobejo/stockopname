<body class="hold-transition sidebar-mini sidebar-collapse">
<link rel="stylesheet" href="<?= base_url('assets/css/stockopname-stock-card-preview.css') ?>">
<div class="wrapper">
    <?php $this->load->view('partial/main/navbar'); ?>
    <?php $this->load->view('partial/main/sidebar'); ?>
    <div class="content-wrapper">
        <section class="content-header"><div class="container-fluid d-flex flex-wrap justify-content-between align-items-center">
            <h1>Barang Qty 0 · QR &amp; Cetak</h1>
            <div class="d-flex flex-wrap" style="gap:8px">
                <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('admin/stockopname/master_opname') ?>">Kembali ke Master</a>
                <button class="btn btn-primary btn-sm zero-work-control" id="zeroAddItem" type="button" data-toggle="modal" data-target="#zeroCreateModal"><i class="fas fa-plus"></i> Tambah Data Stok Qty 0</button>
            </div>
        </div></section>
        <section class="content"><div class="container-fluid">
            <div class="alert alert-info">Daftar stok buku Qty 0 dari master opname lokal. Generate QR tetap tersedia tanpa harus memiliki stok positif di Zahir. Pilihan centang disimpan selama berpindah halaman dan pencarian.</div>
            <div id="zeroQrMessage" class="d-none" role="status" aria-live="polite"></div>
            <div class="row">
                <div class="col-lg-8"><div class="card">
                    <div class="card-header"><strong>Total Barang Qty 0: <span id="zeroTotal"><?= (int)($qty_zero_count ?? 0) ?></span></strong></div>
                    <div class="card-body">
                        <form id="zeroSearchForm" class="input-group mb-3">
                            <input class="form-control zero-work-control" id="zeroSearch" placeholder="Cari kode, nama barang, expired date, atau lot" aria-label="Cari barang Qty 0">
                            <div class="input-group-append"><button class="btn btn-outline-primary zero-work-control" type="submit">Cari</button><button class="btn btn-outline-secondary zero-work-control" id="zeroRefresh" type="button">Refresh</button></div>
                        </form>
                        <div class="d-flex flex-wrap mb-3" style="gap:8px">
                            <button class="btn btn-primary zero-selection-control" id="zeroGenerateSelected" type="button" disabled>Generate QR Tercentang</button>
                            <button class="btn btn-outline-primary zero-selection-control" id="zeroShowSelected" type="button" data-toggle="modal" data-target="#zeroSelectedModal" disabled>List Tercentang (<span class="zero-selected-count">0</span>)</button>
                            <button class="btn btn-success zero-selection-control" id="zeroPrintCards" type="button" disabled>Pratinjau &amp; Print QR Tercentang</button>
                            <button class="btn btn-outline-success zero-selection-control" id="zeroPrintList" type="button" disabled>Print Daftar Tercentang</button>
                            <button class="btn btn-outline-secondary zero-selection-control" id="zeroClearSelected" type="button" disabled>Hapus Centang</button>
                        </div>
                        <small class="text-muted d-block mb-2">Centang maksimal 200 barang. Centang pada judul tabel memilih halaman aktif. Generate QR dahulu sebelum mencetak.</small>
                        <div class="table-responsive"><table class="table table-sm table-bordered table-hover" id="zeroQrTable">
                            <thead><tr><th><input type="checkbox" id="zeroCheckPage" class="zero-work-control" aria-label="Centang semua barang pada halaman ini"></th><th>Kode Barang</th><th>Nama Barang</th><th>Expired Date</th><th>Lot</th><th>Qty Buku</th><th>QR</th><th>Aksi</th></tr></thead>
                            <tbody id="zeroQrRows"></tbody>
                        </table></div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center">
                            <span id="zeroPageInfo" role="status"></span>
                            <div><button class="btn btn-outline-secondary btn-sm" id="zeroPrev" type="button">Sebelumnya</button> <button class="btn btn-outline-secondary btn-sm" id="zeroNext" type="button">Berikutnya</button></div>
                        </div>
                    </div>
                </div></div>
                <div class="col-lg-4"><div class="card"><div class="card-header">Preview Cetak QRCODE</div><div class="card-body p-2 text-center">
                    <p id="zeroPreviewEmpty" class="text-muted">Klik Lihat QR pada barang atau Generate QR untuk menampilkan hasil.</p>
                    <div id="zeroPreview" class="d-none">
                        <div class="stock-card-preview">
                            <div id="zeroPreviewName" class="stock-card-name"></div>
                            <div class="stock-card-qr"><img id="zeroPreviewImage" alt="QR barang Qty 0"></div>
                            <div class="stock-card-foot">EXPIRED DATE : <span id="zeroPreviewExpired"></span></div>
                        </div>
                        <a id="zeroPreviewDownload" class="btn btn-outline-primary btn-sm mt-2" download="qr-qty-zero.png">Unduh QR</a>
                        <a id="zeroPreviewPrint" class="btn btn-success btn-sm mt-2" target="_blank" rel="noopener">Pratinjau Cetak</a>
                    </div>
                </div></div></div>
            </div>
        </div></section>
    </div>
    <div class="modal fade" id="zeroCreateModal" tabindex="-1" aria-labelledby="zeroCreateTitle" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" id="zeroCreateForm" autocomplete="off">
        <div class="modal-header"><h5 id="zeroCreateTitle" class="modal-title">Tambah Data Stok Qty 0</h5><button type="button" class="close zero-create-control" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
            <p class="text-muted">Stok buku otomatis 0. Setelah disimpan, gunakan Generate QR untuk menyiapkan label opname.</p>
            <div id="zeroCreateMessage" class="d-none" role="status" aria-live="polite"></div>
            <div class="form-group"><label for="zeroCreateCode">Kode barang</label><input class="form-control zero-create-control" id="zeroCreateCode" name="kode_barang" maxlength="50" required></div>
            <div class="form-group"><label for="zeroCreateName">Nama barang</label><input class="form-control zero-create-control" id="zeroCreateName" name="nama_barang" maxlength="255" required></div>
            <div class="form-group"><label for="zeroCreateExpired">Expired date</label><input type="date" class="form-control zero-create-control" id="zeroCreateExpired" name="expired_date" min="1000-01-01" max="9999-12-31" required></div>
            <div class="form-group"><label for="zeroCreateLot">Lot (opsional)</label><input class="form-control zero-create-control" id="zeroCreateLot" name="no_lot" maxlength="100" placeholder="Otomatis 0 jika kosong"></div>
            <div class="form-group"><label for="zeroCreateDimension">Dimensi / isi pcs per box (opsional)</label><input type="number" class="form-control zero-create-control" id="zeroCreateDimension" name="dimensi" min="0" max="2147483647" step="1" value="0"><small class="form-text text-muted">Gunakan 0 jika belum tersedia. Hasil opname menggunakan pcs sampai dimensi valid.</small></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary zero-create-control" data-dismiss="modal">Batal</button><button class="btn btn-primary zero-create-control" id="zeroCreateSave" type="submit">Simpan Stok Qty 0</button></div>
    </form></div></div>
    <div class="modal fade" id="zeroSelectedModal" tabindex="-1" aria-labelledby="zeroSelectedTitle" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 id="zeroSelectedTitle" class="modal-title">List Barang Tercentang (<span class="zero-selected-count">0</span>)</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body"><div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Kode</th><th>Nama Barang</th><th>Expired Date</th><th>Lot</th><th>Pilihan</th></tr></thead><tbody id="zeroSelectedRows"></tbody></table></div></div>
        <div class="modal-footer"><button class="btn btn-success zero-selection-control" id="zeroModalPrintCards" type="button">Pratinjau QR Tercentang</button><button class="btn btn-outline-success zero-selection-control" id="zeroModalPrintList" type="button">Print Daftar</button><button class="btn btn-secondary" type="button" data-dismiss="modal">Tutup</button></div>
    </div></div></div>
</div>
<script>
window.stockQtyZeroQrConfig = <?= json_encode([
    'base' => base_url('admin/stockopname/master_opname/qty-zero/'),
    'token' => $master_action_token ?? '',
    'csrf' => $this->config->item('csrf_protection') ? ['name' => $this->security->get_csrf_token_name(), 'hash' => $this->security->get_csrf_hash()] : null,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= base_url('assets/js/stockopname-qty-zero-qr.js?v=20261226') ?>"></script>
