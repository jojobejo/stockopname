<style>
#data-master-duplicates .dup-wrap{padding:16px;max-width:1200px;margin:auto;color:#334155}
#data-master-duplicates .dup-bar,#data-master-duplicates .dup-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
#data-master-duplicates .dup-title{font-size:18px;font-weight:700;margin:0 0 4px}#data-master-duplicates .dup-help{font-size:13px;color:#64748b;margin:0}
#data-master-duplicates .dup-group{border:1px solid #dbe2ea;border-radius:10px;background:#fff;margin-bottom:14px;overflow:hidden}
#data-master-duplicates .dup-heading{padding:12px 14px;background:#f8fafc;border-bottom:1px solid #e2e8f0}#data-master-duplicates .dup-name{font-size:15px;font-weight:700;margin:0 0 6px;overflow-wrap:anywhere}
#data-master-duplicates .dup-meta{display:flex;gap:6px;flex-wrap:wrap;font-size:12px}#data-master-duplicates .dup-meta span{padding:3px 8px;border-radius:5px;background:#e9eef5}#data-master-duplicates .dup-meta .dup-excess{background:#fff0df;color:#9a3412}
#data-master-duplicates .dup-member{padding:10px 14px;border-bottom:1px solid #edf0f4}#data-master-duplicates .dup-member.is-kept{background:#f0fdf4;box-shadow:inset 3px 0 #15803d}
#data-master-duplicates .dup-choice{display:flex;align-items:center;gap:10px;cursor:pointer;margin:0;font-weight:400;min-height:32px}#data-master-duplicates .dup-choice input{width:17px;height:17px;flex-shrink:0;accent-color:#15803d}
#data-master-duplicates .dup-item-main{flex:1;min-width:0;overflow-wrap:anywhere}#data-master-duplicates .dup-item-main strong{font-size:13px}#data-master-duplicates .dup-item-sub{font-size:12px;color:#64748b;margin-top:2px}
#data-master-duplicates .dup-kept-label{font-size:11px;font-weight:700;color:#166534}#data-master-duplicates .dup-member:not(.is-kept) .dup-kept-label{visibility:hidden}
#data-master-duplicates details{margin-left:27px;font-size:12px;color:#64748b}#data-master-duplicates summary{cursor:pointer;width:fit-content;padding:3px 0}#data-master-duplicates .dup-detail{display:flex;flex-wrap:wrap;gap:6px 18px;padding:5px 0;overflow-wrap:anywhere}
#data-master-duplicates .dup-footer{padding:10px 14px;font-size:12px;color:#64748b}#data-master-duplicates .dup-empty{background:#fff;border:1px dashed #cbd5e1;border-radius:10px;text-align:center;padding:32px 16px;color:#64748b}
#data-master-duplicates .dup-pagination{align-items:center;justify-content:center;gap:12px;font-size:13px;margin:16px 0}#data-master-duplicates .dup-pagination:not([hidden]){display:flex}
@media(max-width:576px){#data-master-duplicates .dup-wrap{padding:10px}#data-master-duplicates .dup-footer .btn{width:100%}}
</style>
<div class="dup-wrap">
    <div class="dup-bar mb-3">
        <div><h2 class="dup-title">Duplikasi Master Opname</h2><p class="dup-help">Pilih data yang disimpan, lalu hapus sisanya. Qty tetap.</p></div>
        <div class="d-flex flex-wrap" style="gap:8px">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="dupRefresh"><i class="fas fa-sync-alt mr-1" aria-hidden="true"></i> Muat ulang</button>
            <button type="button" class="btn btn-danger btn-sm" id="dupBulk" disabled><i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Hapus Semua Duplikasi</button>
        </div>
    </div>
    <div id="dupNotice" role="status" aria-live="polite" hidden></div>
    <div id="dupStatus" class="dup-help mb-2" role="status" aria-live="polite"></div>
    <div id="dupGroups" aria-busy="false"></div>
    <div class="dup-pagination" id="dupPagination" hidden><button type="button" id="dupPrev" class="btn btn-outline-secondary btn-sm">Sebelumnya</button><span id="dupPage"></span><button type="button" id="dupNext" class="btn btn-outline-secondary btn-sm">Berikutnya</button></div>
    <p class="dup-help">Kriteria: nama persis, qty, dan expired date sama. Hapus semua mencakup seluruh halaman dan otomatis menyimpan ID terkecil di setiap kelompok, terlepas dari pilihan baris.</p>
</div>
<script>
window.addEventListener('load', function () {
    var page = 1, busy = false, groups = [];
    var root = '<?= base_url('admin/stockopname/master_opname/duplicates') ?>';
    function display(value) { return value == null || value === '' ? '-' : String(value); }
    function date(value) {
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
        return match && match[1] !== '0000' ? match[3] + '/' + match[2] + '/' + match[1] : display(value);
    }
    function csrf(data) { if (window.dupCsrf) { data[window.dupCsrf.name] = window.dupCsrf.hash; } return data; }
    function receive(res) { if (res.csrf) { window.dupCsrf = res.csrf; } }
    function notice(message, success) { $('#dupNotice').attr('class', 'alert py-2 px-3 ' + (success ? 'alert-success' : 'alert-danger')).text(message).prop('hidden', false); }
    function select(index) {
        var panel = $('#dupGroup' + index), checked = panel.find('input:checked');
        panel.find('.dup-member').removeClass('is-kept'); checked.closest('.dup-member').addClass('is-kept');
        panel.find('.dup-selection').text('Simpan ID ' + checked.val() + ' · Sisanya dihapus permanen');
    }
    function load() {
        if (busy) { return; }
        busy = true;
        $('#dupGroups').empty().attr('aria-busy', 'true'); $('#dupStatus').text('Memuat duplikasi...');
        $('#dupPagination').prop('hidden', true); $('#dupPrev,#dupNext,#dupRefresh,#dupBulk').prop('disabled', true);
        $.getJSON(root + '/list', {page: page}).done(function (res) {
            receive(res);
            if (!res.status) { $('#dupStatus').text(res.message); return; }
            page = res.data.page; groups = res.data.groups;
            $('#dupBulk').prop('disabled', !res.data.total);
            $('#dupStatus').text(res.data.total + ' kelompok duplikasi · Pilih satu data di setiap kelompok');
            $('#dupPage').text(page + ' / ' + res.data.pages); $('#dupPagination').prop('hidden', res.data.pages <= 1);
            $('#dupPrev').prop('disabled', page <= 1); $('#dupNext').prop('disabled', page >= res.data.pages);
            if (!groups.length) { $('<div class="dup-empty">').text('Tidak ada data duplikasi. Master Opname sudah rapi.').appendTo('#dupGroups'); $('#dupStatus').text('0 kelompok duplikasi'); }
            groups.forEach(function (group, index) {
                var panel = $('<section class="dup-group">').attr({id: 'dupGroup' + index, 'aria-labelledby': 'dupName' + index}).appendTo('#dupGroups');
                var heading = $('<div class="dup-heading">').appendTo(panel);
                $('<h3 class="dup-name">').attr('id', 'dupName' + index).text(group.nama_barang).appendTo(heading);
                var meta = $('<div class="dup-meta">').appendTo(heading);
                $('<span>').text('Qty ' + display(group.qty)).appendTo(meta); $('<span>').text('ED ' + date(group.expired_date)).appendTo(meta);
                $('<span class="dup-excess">').text(group.members.length + ' data · ' + (group.members.length - 1) + ' duplikat').appendTo(meta);
                var choices = $('<div role="radiogroup">').attr('aria-label', 'Data yang disimpan untuk ' + group.nama_barang).appendTo(panel);
                group.members.forEach(function (item, n) {
                    var member = $('<div class="dup-member">').appendTo(choices), choice = $('<label class="dup-choice">').appendTo(member);
                    $('<input type="radio">').attr({name: 'dupKeep' + index, value: item.id, 'aria-label': 'Simpan ID ' + item.id}).data('group', index).prop('checked', n === 0).appendTo(choice);
                    var info = $('<div class="dup-item-main">').appendTo(choice);
                    $('<strong>').text('ID ' + item.id + ' · ' + display(item.kode_barang)).appendTo(info);
                    $('<div class="dup-item-sub">').text('Lot ' + display(item.no_lot) + ' · ' + display(item.input_source)).appendTo(info);
                    $('<span class="dup-kept-label">').text('Disimpan').appendTo(choice);
                    var details = $('<details>').appendTo(member); $('<summary>').text('Detail').appendTo(details);
                    var extra = $('<div class="dup-detail">').appendTo(details);
                    [['Qty box',item.qty_box],['Qty pcs',item.qty_pcs],['Pending',item.pending_qty],['QR',item.qrcode_value || item.qrcode],['Dibuat',item.created_at]].forEach(function (pair) { $('<span>').text(pair[0] + ': ' + display(pair[1])).appendTo(extra); });
                });
                var footer = $('<div class="dup-footer">').appendTo(panel); $('<span class="dup-selection">').appendTo(footer);
                $('<button type="button" class="btn btn-danger btn-sm dupResolve">').text('Hapus ' + (group.members.length - 1) + ' duplikat').data('group', index).appendTo(footer);
                select(index);
            });
        }).fail(function () { $('#dupStatus').text('Gagal memuat duplikasi. Klik Muat ulang untuk mencoba lagi.'); })
        .always(function () { busy = false; $('#dupGroups').attr('aria-busy', 'false'); $('#dupRefresh').prop('disabled', false); $('#dupBulk').text('Hapus Semua Duplikasi'); });
    }
    $('#dupBulk').on('click', function () {
        if (busy) { return; }
        busy = true;
        $('#dupNotice').prop('hidden', true);
        $('#dupGroups button,#dupGroups input,#dupRefresh,#dupPrev,#dupNext,#dupBulk').prop('disabled', true);
        $('#dupBulk').text('Menghitung duplikasi...');
        function finish() { busy = false; load(); }
        $.getJSON(root + '/bulk-preview').done(function (res) {
            receive(res);
            if (!res.status) { notice(res.message, false); finish(); return; }
            if (!res.data.deleted) { notice('Tidak ada duplikasi yang perlu dihapus.', true); finish(); return; }
            var count = Number(res.data.deleted).toLocaleString('id-ID'), total = Number(res.data.groups).toLocaleString('id-ID');
            if (!window.confirm('Hapus SEMUA duplikasi di seluruh halaman?\n\n' +
                'Data dihapus: ' + count + ' baris\nKelompok diproses: ' + total + '\n\n' +
                'Tersisa 1 data (ID terkecil) di setiap kelompok.\nPilihan baris per kelompok tidak digunakan. Qty tetap.\n\nPenghapusan permanen. Lanjutkan?')) {
                finish(); return;
            }
            $('#dupBulk').text('Menghapus semua duplikasi...');
            $.ajax({url: root + '/bulk-resolve', method: 'POST', dataType: 'json', data: csrf({preview_token: res.data.preview_token,
                action_token: <?= json_encode($master_action_token ?? '') ?>})})
            .done(function (result) {
                receive(result); notice(result.message, result.status);
                if (result.status) { page = 1; $('#btnRefreshMasterBarang').trigger('click'); }
            }).fail(function () { notice('Koneksi terputus. Muat ulang daftar untuk memeriksa hasil penghapusan.', false); })
            .always(finish);
        }).fail(function () { notice('Gagal menghitung duplikasi. Silakan coba lagi.', false); finish(); });
    });
    $('#dupRefresh').on('click', load);
    $('#dupPrev').on('click', function () { if (!busy) { page--; load(); } });
    $('#dupNext').on('click', function () { if (!busy) { page++; load(); } });
    $('a[href="#data-master-duplicates"]').on('shown.bs.tab', load);
    $('#dupGroups').on('change', 'input[type="radio"]', function () { select($(this).data('group')); });
    $('#dupGroups').on('click', '.dupResolve', function () {
        if (busy) { return; }
        var button = $(this), index = button.data('group'), group = groups[index];
        var keep = Number($('input[name="dupKeep' + index + '"]:checked').val());
        if (!keep || !window.confirm(group.nama_barang + '\n\nSimpan ID ' + keep + '.\nHapus permanen ' + (group.members.length - 1) + ' data duplikat?\nQty tetap ' + group.qty + '.')) { return; }
        busy = true; $('#dupGroups button,#dupGroups input,#dupRefresh,#dupPrev,#dupNext,#dupBulk').prop('disabled', true); button.text('Menghapus...');
        $.ajax({url: root + '/resolve', method: 'POST', dataType: 'json', data: csrf({keep_id: keep,
            member_ids: group.members.map(function (item) { return item.id; }), action_token: <?= json_encode($master_action_token ?? '') ?>})})
        .done(function (res) { receive(res); notice(res.message, res.status); if (res.status) { $('#btnRefreshMasterBarang').trigger('click'); } })
        .fail(function () { notice('Koneksi terputus. Muat ulang daftar untuk memeriksa hasil penghapusan.', false); })
        .always(function () { busy = false; load(); });
    });
});
</script>
