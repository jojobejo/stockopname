<?php
defined('BASEPATH') or exit('No direct script access allowed');
$pendingMasterOptions = $pending_master_options ?? [];
$kodeOptions = [];
foreach ($pendingMasterOptions as $option) {
    $kode = (string)($option['nama_barang'] ?? '');
    if ($kode !== '' && !isset($kodeOptions[$kode])) {
        $kodeOptions[$kode] = (string)($option['nama_barang'] ?? '');
    }
}
?>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid d-flex align-items-center justify-content-between">
                <h1 class="m-0"><?= html_escape($page_heading ?? 'Barang Pending') ?></h1>
                <div>
                    <button type="button" id="btnHapusSemuaPending" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Hapus Semua Data Pending</button>
                    <a href="<?= base_url('admin/stockopname/barang-pending/template') ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-download"></i> Unduh Template Excel</a>
                    <a href="<?= base_url('admin/stockopname/barang-pending/export-csv') ?>" class="btn btn-success btn-sm">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </a>
                    <a href="<?= base_url('admin/stockopname/monitoring/pending-opname') ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Dashboard Pending
                    </a>
                </div>
            </div>
        </section>
        <section class="content">
            <div id="pendingUnmatchedWarning" class="alert alert-warning mx-3"<?= empty($summary['unmatched_count']) ? ' style="display:none"' : '' ?>><span id="pendingUnmatchedCount"><?= (int)($summary['unmatched_count'] ?? 0) ?></span> baris pending belum cocok nama barang dan expired date. Lengkapi pemetaan di Barang Pending agar masuk stok pembanding.</div>
            <div class="container-fluid">
                <div class="card mx-0">
                    <div class="card-header font-weight-bold"><i class="fas fa-file-excel mr-1"></i> Import Excel Pending Opname</div>
                    <div class="card-body">
                        <form id="formImportPending" enctype="multipart/form-data">
                            <div class="form-row align-items-end">
                                <div class="col-md-8 form-group">
                                    <label for="fileImportPending">File Excel (.xlsx, maksimal 5 MB / 5.000 baris)</label>
                                    <input type="file" id="fileImportPending" name="file" accept=".xlsx" class="form-control-file" required>
                                </div>
                                <div class="col-md-4 form-group"><button type="submit" id="btnImportPending" class="btn btn-primary"><i class="fas fa-upload"></i> Import Excel</button></div>
                            </div>
                        </form>
                        <p class="small text-muted mb-1">Gunakan enam kolom: kd_faktur, tgl_transksi, kode_barang, nama barang, expired date, qty. Template lama dengan tambahan qty_pcs dan qty_box tetap diterima. Isi tanggal YYYY-MM-DD atau DD/MM/YYYY; simpan kode sebagai teks agar nol awal tetap utuh.</p>
                        <p class="small text-muted mb-0">Pencocokan dan penjumlahan qty menggunakan nama barang + expired date. Kode barang dan lot hanya informasi. Impor menambah data; hanya baris identik (faktur, tanggal transaksi, kode, nama, expired, qty) yang diabaikan; qty berbeda tetap masuk. Faktur berbeda tetap diimpor meskipun nama dan expired sama. Kesalahan data membatalkan seluruh file. Hanya qty yang disimpan dan ditambahkan ke stok buku. Kolom Excel qty_pcs dan qty_box diabaikan dan boleh kosong.</p>
                        <div id="importPendingResult" class="mt-2" role="status" aria-live="polite"></div>
                    </div>
                </div>
                <style>
                    .pending-panel{background:#fff;border:1px solid #e2e8f0;border-radius:8px;box-shadow:0 8px 22px rgba(16,24,40,.06)}
                    .pending-panel .card-header{background:#fff;border-bottom:1px solid #e2e8f0;font-weight:700}
                    .pending-stat{border:1px solid #e2e8f0;border-radius:8px;background:#fff;padding:12px}
                    .pending-stat span{display:block;color:#64748b;font-size:12px}.pending-stat strong{font-size:20px}
                    .pending-code{font-family:monospace;font-weight:700}.pending-table-wrap{max-height:620px;overflow:auto}
                    .pending-pagination{padding:12px 16px;border-top:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
                    .pending-panel .select2-container{width:100%!important}
                </style>
                <div class="row mb-3">
                    <div class="col-md-3 mb-2"><div class="pending-stat"><span>Total Item</span><strong id="statTotalItem"><?= (int)($summary['total_item'] ?? 0) ?></strong></div></div>
                    <div class="col-md-3 mb-2"><div class="pending-stat"><span>Total Qty</span><strong id="statTotalQty"><?= (int)($summary['total_qty'] ?? 0) ?></strong></div></div>
                    <div class="col-md-3 mb-2"><div class="pending-stat"><span>Total Qty PCS</span><strong id="statTotalPcs"><?= (int)($summary['total_qty_pcs'] ?? 0) ?></strong></div></div>
                    <div class="col-md-3 mb-2"><div class="pending-stat"><span>Total Qty Box</span><strong id="statTotalBox"><?= (int)($summary['total_qty_box'] ?? 0) ?></strong></div></div>
                </div>
                <div class="row">
                    <div class="col-lg-4 mb-3">
                        <div class="card pending-panel">
                            <div class="card-header"><i class="fas fa-box-open mr-1"></i> Input Barang Pending</div>
                            <form id="formBarangPending" class="card-body">
                                <input type="hidden" name="id" id="pendingId">
                                <input type="hidden" name="nama_barang" id="namaBarang"><input type="hidden" name="expired_date" id="pendingExpiredValue">
                                <div class="form-group">
                                    <label>Kode faktur</label>
                                    <input name="kd_do" id="kdDo" class="form-control pending-code" maxlength="100" required>
                                </div>
                                <div class="form-group">
                                    <label>Nama barang</label>
                                    <select id="kodeBarang" class="form-control" required>
                                        <option value="">Pilih nama barang</option>
                                        <?php foreach ($kodeOptions as $kode => $nama): ?>
                                            <option value="<?= html_escape($kode) ?>" data-nama="<?= html_escape($nama) ?>"><?= html_escape($nama) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Kode barang (informasi)</label>
                                    <input name="kode_barang" id="pendingCodeInfo" class="form-control" maxlength="50">
                                </div>
                                <div class="form-group">
                                    <label>Lot (informasi)</label>
                                    <input name="no_lot" id="noLot" class="form-control" maxlength="100" value="-">
                                </div>
                                <div class="form-row">
                                    <div class="col-8 form-group">
                                        <label>Expired date</label>
                                        <select id="expiredDate" class="form-control" required disabled>
                                            <option value="">Pilih nama barang dulu</option>
                                        </select>
                                    </div>
                                    <div class="col-4 form-group">
                                        <label>Dimensi</label>
                                        <input id="dimensi" type="number" min="0" step="1" class="form-control" value="0" readonly>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-4 form-group"><label>Qty</label><input name="qty" id="qty" type="number" min="0" step="1" class="form-control" value="0" required></div>
                                </div>
                                <div class="d-flex">
                                    <button type="submit" id="btnSimpanPending" class="btn btn-primary flex-fill mr-2"><i class="fas fa-save"></i> Simpan</button>
                                    <button type="button" id="btnResetPending" class="btn btn-outline-secondary"><i class="fas fa-undo"></i></button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="col-lg-8 mb-3">
                        <div class="card pending-panel">
                            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                                <span>Data Pending</span>
                                <select id="filterStatusPending" class="form-control form-control-sm my-1" style="width:auto;max-width:100%" aria-label="Filter status pending">
                                    <option value="">Semua Status</option>
                                    <option value="unmatched">Perlu Dipetakan Kembali</option>
                                    <option value="matched">Masuk Pembanding</option>
                                </select>
                                <div class="input-group input-group-sm" style="max-width:360px">
                                    <input type="search" class="form-control" id="searchPending" placeholder="Cari barang pending">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-primary" type="button" id="btnCariPending"><i class="fas fa-search"></i></button>
                                        <button class="btn btn-outline-secondary" type="button" id="btnRefreshPending"><i class="fas fa-sync-alt"></i></button>
                                    </div>
                                </div>
                            </div>
                            <div class="pending-table-wrap">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Kode Barang</th>
                                            <th>Nama Barang</th>
                                            <th>Expired</th>
                                            <th class="text-right">Qty</th>
                                            <th class="text-right">Box</th>
                                            <th class="text-right">PCS</th>
                                            <th>Status</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="barangPendingRows"><tr><td colspan="8" class="text-center text-muted p-4">Memuat data...</td></tr></tbody>
                                </table>
                            </div>
                            <div class="pending-pagination">
                                <div class="text-muted small" id="pendingPageInfo">Menampilkan 0-0 dari 0 data</div>
                                <ul class="pagination pagination-sm mb-0" id="pendingPagination"></ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
    <footer class="main-footer"><strong>Copyright &copy; 2022 <a href="https://kiu.co.id">PT.KARISMA INDOARGO UNIVERSAL</a>.</strong></footer>
</div>
<script>
window.addEventListener('load', function () {
    var pendingRows = {};
    var requestedEditId = '';
    try {
        requestedEditId = new URLSearchParams(window.location.search).get('edit_id') || '';
    } catch (error) {
        requestedEditId = '';
    }
    var masterRows = <?= json_encode($pendingMasterOptions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || [];
    var masterByCode = {};
    var pendingPage = 1;
    function pendingName(value) { return String(value || '').replace(/\*/g, '').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
    masterRows.forEach(function (row) {
        var kode = pendingName(row.nama_barang);
        if (!masterByCode[kode]) { masterByCode[kode] = []; }
        masterByCode[kode].push(row);
    });
    function esc(value) { return String(value === null || value === undefined ? '' : value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;'); }
    function notify(icon, message) { if (typeof Swal !== 'undefined') { Swal.fire({toast:true,position:'top-end',icon:icon,title:message,showConfirmButton:false,timer:2600}); } else { alert(message); } }
    function toInt(value) { var parsed = parseInt(value, 10); return isNaN(parsed) || parsed < 0 ? 0 : parsed; }
    function formatDate(value) {
        value = String(value || '').trim();
        if (!value || value === '0000-00-00') { return '-'; }
        var match = value.match(/^(\d{4})-(\d{2})-(\d{2})/);
        return match ? match[3] + '/' + match[2] + '/' + match[1] : value;
    }
    function initKodeBarangSelect2() {
        if (!$.fn.select2) { return; }
        $('#kodeBarang').select2({
            theme: 'bootstrap4',
            width: '100%',
            placeholder: 'Cari nama barang',
            allowClear: true,
            matcher: function (params, data) {
                var term = $.trim(params.term || '').toLowerCase();
                if (term === '') { return data; }
                if (!data.element) { return null; }

                var $option = $(data.element);
                var kode = String($option.data('kode') || '').toLowerCase();
                var nama = String($option.data('nama') || '').toLowerCase();
                var text = String(data.text || '').toLowerCase();
                return kode.indexOf(term) > -1 || nama.indexOf(term) > -1 || text.indexOf(term) > -1 ? data : null;
            }
        });
    }
    function refreshKodeBarangSelect2() {
        if ($.fn.select2 && $('#kodeBarang').data('select2')) {
            $('#kodeBarang').trigger('change.select2');
        }
    }
    function selectedMasterRow() {
        var kode = $('#kodeBarang').val(), expired = $('#expiredDate').val();
        var rows = masterByCode[pendingName(kode)] || [];
        for (var i = 0; i < rows.length; i++) {
            if (String(rows[i].id) === String(expired || '')) { return rows[i]; }
        }
        return null;
    }
    function recalcQty() {}
    function setMasterFields() {
        var row = selectedMasterRow();
        if (!row) {
            $('#pendingExpiredValue').val('');
        }
        if (!row) {
            $('#namaBarang').val('');
            $('#dimensi').val(0);
            recalcQty();
            return null;
        }
        $('#namaBarang').val(row.nama_barang || '');
        $('#pendingExpiredValue').val(row.expired_date || '');
        $('#dimensi').val(toInt(row.dimensi));
        recalcQty();
        return row;
    }
    function populateExpiredOptions(kode, selected, lot) {
        var rows = masterByCode[pendingName(kode)] || [];
        var html = rows.length ? '<option value="">Pilih expired date</option>' : '<option value="">Tidak ada expired date</option>';
        rows.forEach(function (row) {
            var expired = String(row.expired_date || '');
            var label = expired + ' | Qty: ' + toInt(row.qty) + ' | Dimensi: ' + toInt(row.dimensi);
            html += '<option value="' + esc(row.id) + '">' + esc(label) + '</option>';
        });
        $('#expiredDate').html(html).prop('disabled', !rows.length);
        if (selected) {
            var match = rows.filter(function (row) { return row.expired_date === selected; })[0];
            $('#expiredDate').val(match ? match.id : '');
        }
        setMasterFields();
    }
    function resetForm() {
        $('#formBarangPending')[0].reset();
        $('#pendingId').val('');
        $('#noLot').val('');
        $('#qty,#dimensi').val(0);
        $('#kodeBarang').val('');
        refreshKodeBarangSelect2();
        populateExpiredOptions('', '');
        $('#btnSimpanPending').html('<i class="fas fa-save"></i> Simpan');
    }
    function updateSummary(summary) {
        summary = summary || {};
        $('#statTotalItem').text(summary.total_item || 0);
        $('#statTotalQty').text(summary.total_qty || 0);
        $('#statTotalPcs').text(summary.total_qty_pcs || 0);
        $('#statTotalBox').text(summary.total_qty_box || 0);
        $('#pendingUnmatchedCount').text(summary.unmatched_count || 0);
        $('#pendingUnmatchedWarning').toggle(toInt(summary.unmatched_count) > 0);
    }
    function renderPagination(pagination) {
        pagination = pagination || {};
        var page = toInt(pagination.page) || 1;
        var perPage = toInt(pagination.per_page) || 10;
        var totalRows = toInt(pagination.total_rows);
        var totalPages = Math.max(1, toInt(pagination.total_pages) || 1);
        var fromRow = totalRows > 0 ? ((page - 1) * perPage) + 1 : 0;
        var toRow = Math.min(totalRows, page * perPage);
        var startPage = Math.max(1, page - 2);
        var endPage = Math.min(totalPages, page + 2);
        var html = '';

        $('#pendingPageInfo').text('Menampilkan ' + fromRow + '-' + toRow + ' dari ' + totalRows + ' data');
        html += '<li class="page-item ' + (page <= 1 ? 'disabled' : '') + '"><button type="button" class="page-link btn-page-pending" data-page="' + (page - 1) + '"><i class="fas fa-chevron-left"></i></button></li>';
        for (var i = startPage; i <= endPage; i++) {
            html += '<li class="page-item ' + (i === page ? 'active' : '') + '"><button type="button" class="page-link btn-page-pending" data-page="' + i + '">' + i + '</button></li>';
        }
        html += '<li class="page-item ' + (page >= totalPages ? 'disabled' : '') + '"><button type="button" class="page-link btn-page-pending" data-page="' + (page + 1) + '"><i class="fas fa-chevron-right"></i></button></li>';
        $('#pendingPagination').html(html);
    }
    function editPendingRow(id) {
        var row = pendingRows[id];
        if (!row) { notify('error', 'Data pending tidak ditemukan.'); return; }
        $('#pendingId').val(row.id);
        $('#kdDo').val(row.kd_do || '');
        $('#pendingCodeInfo').val(row.kode_barang || '');
        $('#noLot').val(row.no_lot || '-');
        var name = row.master_nama_barang || row.nama_barang || '';
        var $nameOption = $('#kodeBarang option').filter(function () { return pendingName(this.value) === pendingName(name); }).first();
        if (!$nameOption.length) {
            $('#kodeBarang').append('<option value="' + esc(name) + '" data-nama="' + esc(name) + '">' + esc(name + ' - data lama') + '</option>');
        } else { name = $nameOption.val(); }
        $('#kodeBarang').val(name);
        refreshKodeBarangSelect2();
        $('#qty').val(row.qty);

        populateExpiredOptions(name, row.expired_date);
        $('#namaBarang').val(row.nama_barang || '');
        if (!selectedMasterRow()) {
            $('#namaBarang').val(row.nama_barang);
            $('#noLot').val(row.no_lot);
            $('#qty').val(row.qty);
        }
        $('#btnSimpanPending').html('<i class="fas fa-save"></i> Update');
        window.scrollTo({top: 0, behavior: 'smooth'});
    }
    function loadPendingDetailForEdit(id) {
        $.ajax({
            url: '<?= base_url('admin/stockopname/barang-pending/detail') ?>',
            type: 'POST',
            dataType: 'json',
            data: {id: id}
        }).done(function (res) {
            if (!res.status || !res.data) { notify('error', res.message || 'Data pending tidak ditemukan.'); return; }
            pendingRows[res.data.id] = res.data;
            editPendingRow(res.data.id);
        }).fail(function () {
            notify('error', 'Server gagal memuat detail data pending');
        });
    }
    function loadRows(resetSearch, page) {
        if (resetSearch) { $('#searchPending').val(''); }
        pendingPage = page || pendingPage || 1;
        $('#barangPendingRows').html('<tr><td colspan="8" class="text-center text-muted p-4">Memuat data...</td></tr>');
        $.getJSON('<?= base_url('admin/stockopname/barang-pending/list') ?>', {keyword: $.trim($('#searchPending').val()), status: $('#filterStatusPending').val(), page: pendingPage}, function (res) {
            if (!res.status) { notify('error', res.message || 'Gagal memuat data'); return; }
            updateSummary(res.data.summary);
            renderPagination(res.data.pagination);
            var rows = res.data.rows || [];
            pendingRows = {};
            if (!rows.length) { $('#barangPendingRows').html('<tr><td colspan="8" class="text-center text-muted p-4">Tidak ada data pending yang sesuai filter.</td></tr>'); return; }
            $('#barangPendingRows').html(rows.map(function (row) {
                pendingRows[row.id] = row;
                var badge = parseInt(row.master_id || 0, 10) > 0 ? '<span class="badge badge-success">Masuk pembanding</span>' : '<span class="badge badge-warning">Perlu dipetakan kembali</span>';
                return '<tr>' +
                    '<td class="pending-code">' + esc(row.kode_barang) + '</td>' +
                    '<td>' + esc(row.nama_barang) + '</td>' +
                    '<td>' + esc(row.no_lot || '-') + ' / ' + esc(formatDate(row.expired_date)) + '</td>' +
                    '<td class="text-right">' + esc(row.qty) + '</td>' +
                    '<td class="text-right">' + esc(row.qty_box) + '</td>' +
                    '<td class="text-right">' + esc(row.qty_pcs) + '</td>' +
                    '<td>' + badge + '</td>' +
                    '<td class="text-center"><button type="button" class="btn btn-outline-primary btn-sm btn-edit-pending" data-id="' + esc(row.id) + '"><i class="fas fa-edit"></i></button> <button type="button" class="btn btn-outline-danger btn-sm btn-delete-pending" data-id="' + esc(row.id) + '"><i class="fas fa-trash"></i></button></td>' +
                    '</tr>';
            }).join(''));
            if (requestedEditId !== '' && pendingRows[requestedEditId]) {
                editPendingRow(requestedEditId);
                requestedEditId = '';
            } else if (requestedEditId !== '') {
                loadPendingDetailForEdit(requestedEditId);
                requestedEditId = '';
            }
        }).fail(function () {
            $('#barangPendingRows').html('<tr><td colspan="8" class="text-center text-danger p-4">Gagal memuat data pending.</td></tr>');
        });
    }
    $('#btnHapusSemuaPending').on('click', function () {
        var $button = $(this);
        var runDelete = function () {
            $button.prop('disabled', true);
            var data = {confirmation:'HAPUS SEMUA'};
            var csrf = <?= json_encode($this->config->item('csrf_protection') ? ['name' => $this->security->get_csrf_token_name(), 'hash' => $this->security->get_csrf_hash()] : null) ?>;
            if (csrf && csrf.name) { data[csrf.name] = csrf.hash; }
            $.ajax({url:'<?= base_url('admin/stockopname/barang-pending/delete-all') ?>',type:'POST',dataType:'json',data:data})
                .done(function (res) {
                    notify(res.status ? 'success' : 'error', res.message || 'Data diproses');
                    if (res.status) { resetForm(); $('#searchPending').val(''); loadRows(false, 1); }
                })
                .fail(function () { notify('error', 'Server gagal menghapus semua data pending.'); })
                .always(function () { $button.prop('disabled', false); });
        };
        var message = 'Seluruh data pending akan dihapus, termasuk data di luar pencarian dan halaman ini. Stok buku kembali tanpa tambahan pending. Ekspor CSV terlebih dahulu bila diperlukan. Tindakan ini tidak dapat dibatalkan.';
        if (typeof Swal !== 'undefined') {
            Swal.fire({icon:'warning',title:'Hapus semua data pending?',text:message,showCancelButton:true,confirmButtonText:'Ya, hapus semua',cancelButtonText:'Batal',confirmButtonColor:'#dc3545'})
                .then(function (result) { if (result.isConfirmed) { runDelete(); } });
        } else if (confirm(message)) { runDelete(); }
    });
    $('#btnResetPending').on('click', resetForm);
    $('#formImportPending').on('submit', function (event) {
        event.preventDefault();
        var file = $('#fileImportPending')[0].files[0];
        var $result = $('#importPendingResult'), $button = $('#btnImportPending');
        if (!file || !/\.xlsx$/i.test(file.name) || file.size > 5 * 1024 * 1024) {
            $result.attr('class', 'alert alert-danger mt-2').text('Pilih file .xlsx maksimal 5 MB.'); return;
        }
        $button.prop('disabled', true).text('Mengimpor...');
        $result.attr('class', 'mt-2 text-muted').text('Memvalidasi dan mengimpor data...');
        $.ajax({url:'<?= base_url('admin/stockopname/barang-pending/import') ?>',type:'POST',dataType:'json',data:new FormData(this),processData:false,contentType:false})
            .done(function (res) {
                $result.attr('class', 'alert mt-2 ' + (res.status ? 'alert-success' : 'alert-danger')).text(res.message || 'Impor selesai.');
                if (res.status) { $('#formImportPending')[0].reset(); loadRows(false, 1); }
            })
            .fail(function (xhr) { $result.attr('class', 'alert alert-danger mt-2').text((xhr.responseJSON && xhr.responseJSON.message) || 'Impor gagal. Periksa koneksi dan batas unggah server.'); })
            .always(function () { $button.prop('disabled', false).html('<i class="fas fa-upload"></i> Import Excel'); });
    });
    $('#btnRefreshPending').on('click', function () { loadRows(true, 1); });
    $('#filterStatusPending').on('change', function () { loadRows(false, 1); });
    $('#btnCariPending').on('click', function () { loadRows(false, 1); });
    $('#searchPending').on('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); loadRows(false, 1); } });
    $('#pendingPagination').on('click', '.btn-page-pending', function () {
        var page = toInt($(this).data('page'));
        if (!page || $(this).closest('.page-item').hasClass('disabled') || $(this).closest('.page-item').hasClass('active')) { return; }
        loadRows(false, page);
    });
    $('#barangPendingRows').on('click', '.btn-edit-pending', function () {
        editPendingRow($(this).data('id'));
    });
    $('#barangPendingRows').on('click', '.btn-delete-pending', function () {
        var id = $(this).data('id');
        var runDelete = function () {
            $.ajax({url:'<?= base_url('admin/stockopname/barang-pending/delete') ?>',type:'POST',dataType:'json',data:{id:id}})
                .done(function (res) { notify(res.status ? 'success' : 'error', res.message || 'Data diproses'); if (res.status) { resetForm(); loadRows(false, pendingPage); } })
                .fail(function () { notify('error', 'Server gagal menghapus data pending'); });
        };
        if (typeof Swal !== 'undefined') {
            Swal.fire({icon:'warning',title:'Hapus barang pending?',showCancelButton:true,confirmButtonText:'Hapus',cancelButtonText:'Batal'}).then(function (result) { if (result.isConfirmed) { runDelete(); } });
        } else if (confirm('Hapus barang pending?')) {
            runDelete();
        }
    });
    $('#formBarangPending').on('submit', function (event) {
        event.preventDefault();
        var $button = $('#btnSimpanPending'), original = $button.html();
        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan');
        $.ajax({url:'<?= base_url('admin/stockopname/barang-pending/save') ?>',type:'POST',dataType:'json',data:$(this).serialize()})
            .done(function (res) {
                if (!res.status) { notify('error', res.message || 'Gagal menyimpan data'); return; }
                notify('success', res.message || 'Barang pending berhasil disimpan');
                resetForm();
                loadRows(false, pendingPage);
            })
            .fail(function (xhr) { notify('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Server gagal menyimpan data'); })
            .always(function () {
                $button.prop('disabled', false).html($('#pendingId').val() ? original : '<i class="fas fa-save"></i> Simpan');
            });
    });
    $('#kodeBarang').on('change', function () { populateExpiredOptions($(this).val(), ''); });
    $('#expiredDate').on('change', setMasterFields);

    initKodeBarangSelect2();
    populateExpiredOptions('', '');
    loadRows(false, 1);
});
</script>
