<section class="content pt-3"><div class="card"><div class="card-header"><h3 class="card-title">Data Master Opname Qty 0</h3></div>
<div class="card-body">
    <p>Master tambahan untuk input manual. Qty lot wajib 0. P = panjang, L = lebar, T = tinggi; isi box = P × L × T.</p>
    <p class="text-muted">CSV: kode_barang, nama_barang, expired_date, qty_lot, p, l, t. Maksimal 5 MB / 20.000 baris. Kode + expired date yang sama diperbarui; data lainnya tetap tersimpan.</p>
    <form id="qtyZeroImport" enctype="multipart/form-data" class="mb-3">
        <div class="form-row align-items-end"><div class="col-md-6"><label for="qtyZeroFile">File CSV</label><input class="form-control-file" id="qtyZeroFile" type="file" name="file" accept=".csv" required></div>
        <div class="col-md-6 mt-2"><button class="btn btn-primary" type="submit">Impor CSV</button>
        <a class="btn btn-outline-secondary" href="<?= base_url('admin/stockopname/master_opname/master-qty-zero/template') ?>">Template CSV</a>
        <a class="btn btn-success" id="qtyZeroExport" href="<?= base_url('admin/stockopname/master_opname/master-qty-zero/export-excel') ?>">Export Excel</a></div></div>
    </form>
    <div id="qtyZeroMessage" role="status" aria-live="polite"></div>
    <form id="qtyZeroSearchForm" class="input-group mb-3"><input id="qtyZeroSearch" class="form-control" placeholder="Cari kode, nama barang, expired date" aria-label="Cari master qty 0"><div class="input-group-append"><button class="btn btn-outline-primary">Cari</button></div></form>
    <div class="table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>Kode Barang</th><th>Nama Barang</th><th>Expired Date</th><th>Qty Lot</th><th>Panjang</th><th>Lebar</th><th>Tinggi</th></tr></thead><tbody id="qtyZeroRows"></tbody></table></div>
    <div class="d-flex align-items-center"><button id="qtyZeroPrev" class="btn btn-outline-secondary btn-sm" type="button">Sebelumnya</button><span id="qtyZeroPage" class="mx-3"></span><button id="qtyZeroNext" class="btn btn-outline-secondary btn-sm" type="button">Berikutnya</button></div>
</div></div></section>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var $ = window.jQuery, page = 1, loaded = false, busy = false;
    var base = <?= json_encode(base_url('admin/stockopname/master_opname/master-qty-zero/')) ?>;
    var token = <?= json_encode($master_action_token) ?>;
    var csrf = <?= json_encode($this->config->item('csrf_protection') ? ['name'=>$this->security->get_csrf_token_name(),'hash'=>$this->security->get_csrf_hash()] : null) ?>;
    function message(text, ok) { $('#qtyZeroMessage').removeClass().addClass('alert '+(ok ? 'alert-success' : 'alert-danger')).text(text); }
    function load() {
        $('#qtyZeroRows').empty().append($('<tr>').append($('<td colspan="7">').text('Memuat...')));
        $.getJSON(base+'list', {q:$('#qtyZeroSearch').val(),page:page}).done(function (response) {
            if (response.csrf) csrf = response.csrf;
            if (!response.status) { $('#qtyZeroRows').empty(); message(response.message,false); return; }
            loaded = true;
            var data = response.data; $('#qtyZeroRows').empty();
            $.each(data.rows, function (_, row) {
                var tr = $('<tr>'); $.each(['kode_barang','nama_barang','expired_date','qty_lot','p','l','t'],function (_, key) { tr.append($('<td>').text(row[key])); }); $('#qtyZeroRows').append(tr);
            });
            if (!data.rows.length) $('#qtyZeroRows').append($('<tr>').append($('<td colspan="7">').text('Belum ada data yang sesuai.')));
            $('#qtyZeroPrev').prop('disabled',page===1); $('#qtyZeroNext').prop('disabled',!data.more); $('#qtyZeroPage').text('Halaman '+page);
        }).fail(function () { message('Gagal memuat master qty 0.',false); });
        $('#qtyZeroExport').attr('href',base+'export-excel?q='+encodeURIComponent($('#qtyZeroSearch').val()));
    }
    $('#tab-master-qty-zero').on('shown.bs.tab',function () { if (!loaded) load(); });
    if (location.hash === '#data-master-qty-zero') $('#tab-master-qty-zero').tab('show');
    $('#qtyZeroSearchForm').on('submit',function (e) { e.preventDefault(); page=1; load(); });
    $('#qtyZeroPrev').on('click',function () { if(page>1) { page--; load(); } });
    $('#qtyZeroNext').on('click',function () { page++; load(); });
    $('#qtyZeroImport').on('submit',function (e) {
        e.preventDefault(); if(busy) return;
        var form = new FormData(this); form.append('action_token',token); if(csrf) form.append(csrf.name,csrf.hash);
        busy = true; $('#qtyZeroImport button').prop('disabled',true);
        $.ajax({url:base+'import',method:'POST',data:form,processData:false,contentType:false,dataType:'json'}).done(function (response) {
            if(response.csrf) csrf=response.csrf; message(response.message,response.status);
            if(response.status) { page=1; load(); $('#qtyZeroImport')[0].reset(); }
        }).fail(function () { message('Impor gagal. Muat ulang halaman untuk memperbarui sesi/token lalu coba lagi.',false); }).always(function () { busy=false; $('#qtyZeroImport button').prop('disabled',false); });
    });
});
</script>
