window.addEventListener('load', function () {
    'use strict';
    var $ = window.jQuery, config = window.stockQtyZeroQrConfig;
    if (!$ || !config) return;
    var selected = new Map(), rows = [], page = 1, pages = 1, busy = false, loading = false, previewId = null;
    function message(text, ok) {
        $('#zeroQrMessage').removeClass('d-none alert-success alert-danger').addClass('alert ' + (ok ? 'alert-success' : 'alert-danger')).text(text);
    }
    function updateCsrf(response) { if (response && response.csrf) config.csrf = response.csrf; }
    function payload(data) {
        data.action_token = config.token;
        if (config.csrf) data[config.csrf.name] = config.csrf.hash;
        return data;
    }
    function controls() {
        var disabled = busy || loading;
        $('.zero-work-control, .zero-row-action, .zero-item-check, .zero-create-control').prop('disabled', disabled);
        $('.zero-selection-control').prop('disabled', disabled || selected.size === 0);
        $('#zeroPrev').prop('disabled', disabled || page <= 1);
        $('#zeroNext').prop('disabled', disabled || page >= pages);
        $('.zero-selected-count').text(selected.size);
        var checked = rows.filter(function (row) { return selected.has(String(row.id)); }).length;
        $('#zeroCheckPage').prop('checked', rows.length > 0 && checked === rows.length).prop('indeterminate', checked > 0 && checked < rows.length);
        $('.zero-item-check').each(function () { this.checked = selected.has(String($(this).attr('data-id'))); });
    }
    function date(value) {
        var match = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
        return match ? match[3] + '/' + match[2] + '/' + match[1] : value;
    }
    function button(label, action, row) {
        return $('<button type="button" class="btn btn-outline-primary btn-sm mr-1 mb-1 zero-row-action">')
            .text(label).attr('data-action', action).attr('data-id', row.id);
    }
    function renderRows() {
        var body = $('#zeroQrRows').empty();
        rows.forEach(function (row) {
            var tr = $('<tr>');
            tr.append($('<td>').append($('<input type="checkbox" class="zero-item-check">').attr('data-id', row.id).attr('aria-label', 'Pilih ' + row.kode_barang)));
            [row.kode_barang, row.nama_barang, date(row.expired_date), row.no_lot, row.qty].forEach(function (value) { tr.append($('<td>').text(value)); });
            tr.append($('<td>').text(row.qr_ready ? 'QR Siap' : 'Belum dibuat / perlu diperbarui'));
            var actions = $('<td>');
            actions.append(button(row.qr_ready ? 'Periksa QR' : 'Generate QR', 'generate', row));
            if (row.qr_ready) actions.append(button('Lihat QR', 'preview', row));
            actions.append(button('Hapus Item', 'delete', row).removeClass('btn-outline-primary').addClass('btn-outline-danger'));
            tr.append(actions); body.append(tr);
        });
        if (!rows.length) body.append($('<tr>').append($('<td colspan="8">').text('Tidak ada barang Qty 0 yang sesuai.')));
        controls();
    }
    function loadPage() {
        if (loading || busy) return;
        loading = true; controls();
        $.getJSON(config.base + 'list', {q: $('#zeroSearch').val(), page: page}).done(function (response) {
            updateCsrf(response);
            if (!response.status) { message(response.message || 'Gagal memuat daftar.', false); return; }
            var data = response.data;
            rows = data.rows; page = data.page; pages = data.pages;
            rows.forEach(function (row) { if (selected.has(String(row.id))) selected.set(String(row.id), row); });
            $('#zeroTotal').text(Number(data.total).toLocaleString('id-ID'));
            $('#zeroPageInfo').text('Halaman ' + page + ' / ' + pages + ' · ' + data.filtered + ' hasil');
            renderRows();
        }).fail(function () { message('Gagal memuat daftar Qty 0. Silakan coba Refresh.', false); })
            .always(function () { loading = false; controls(); });
    }
    function preview(row) {
        if (!row.qr_ready || !row.qr_url) { message('Generate QR barang terlebih dahulu.', false); return; }
        previewId = String(row.id);
        $('#zeroPreviewEmpty').addClass('d-none'); $('#zeroPreview').removeClass('d-none');
        $('#zeroPreviewName').text(row.nama_barang);
        $('#zeroPreviewExpired').text(date(row.expired_date));
        $('#zeroPreviewImage').attr('src', row.qr_url);
        $('#zeroPreviewDownload').attr('href', row.qr_url);
        $('#zeroPreviewPrint').attr('href', config.base + 'print-qrcode/' + encodeURIComponent(row.id));
    }
    async function generate(ids) {
        if (busy || loading || !ids.length) return;
        busy = true; controls();
        var success = 0, failures = [];
        try {
            for (var i = 0; i < ids.length; i++) {
                message('Generate QR: ' + (i + 1) + ' / ' + ids.length, true);
                try {
                    var response = await $.ajax({url: config.base + 'generate-qrcode', type: 'POST', dataType: 'json', data: payload({id: ids[i]})});
                    updateCsrf(response);
                    if (!response.status) { failures.push('ID ' + ids[i] + ': ' + (response.message || 'Gagal generate.')); continue; }
                    success++;
                    if (selected.has(String(response.data.id))) selected.set(String(response.data.id), response.data);
                    if (ids.length === 1) preview(response.data);
                } catch (error) {
                    failures.push('ID ' + ids[i] + ': request gagal.');
                }
            }
        } finally {
            busy = false; controls(); loadPage();
            message(success + ' QR siap, ' + failures.length + ' gagal.' + (failures.length ? ' ' + failures.slice(0, 5).join(' ') : ''), failures.length === 0);
        }
    }
    function renderSelected() {
        var body = $('#zeroSelectedRows').empty();
        selected.forEach(function (row, id) {
            var tr = $('<tr>');
            [row.kode_barang, row.nama_barang, date(row.expired_date), row.no_lot].forEach(function (value) { tr.append($('<td>').text(value)); });
            tr.append($('<td>').append($('<button type="button" class="btn btn-outline-danger btn-sm zero-remove">').attr('data-id', id).text('Batal centang')));
            body.append(tr);
        });
        if (!selected.size) body.append($('<tr>').append($('<td colspan="5">').text('Belum ada barang tercentang.')));
        controls();
    }
    async function deleteItem(row) {
        if (busy || loading || !row) return;
        if (!window.confirm('Hapus item ' + row.kode_barang + ' — ' + row.nama_barang + ' (Exp ' + date(row.expired_date) + ', Lot ' + row.no_lot + ')? QR item yang dihapus tidak dapat digunakan lagi.')) return;
        busy = true; controls();
        var deleted = false;
        try {
            var response = await $.ajax({url: config.base + 'delete', type: 'POST', dataType: 'json', data: payload({id: row.id})});
            updateCsrf(response);
            message(response.message || 'Gagal menghapus item.', !!response.status);
            if (!response.status) return;
            deleted = true;
            selected.delete(String(row.id));
            if (previewId === String(row.id)) {
                previewId = null;
                $('#zeroPreview').addClass('d-none'); $('#zeroPreviewEmpty').removeClass('d-none');
                $('#zeroPreviewImage').attr('src', '');
                $('#zeroPreviewDownload, #zeroPreviewPrint').attr('href', '');
            }
        } catch (error) { message('Gagal menghapus item. Silakan coba kembali.', false); }
        finally { busy = false; controls(); if (deleted) { renderSelected(); loadPage(); } }
    }
    $('#zeroCreateModal').on('hide.bs.modal', function (event) { if (busy) event.preventDefault(); });
    $('#zeroCreateForm').on('submit', async function (event) {
        event.preventDefault();
        if (busy || loading || !this.reportValidity()) return;
        var form = this, posted = {}, created = null;
        $(form).serializeArray().forEach(function (field) { posted[field.name] = field.value; });
        busy = true; controls(); $('#zeroCreateMessage').addClass('d-none');
        try {
            var response = await $.ajax({url: config.base + 'create', type: 'POST', dataType: 'json', data: payload(posted)});
            updateCsrf(response);
            if (response.status) { created = response.data; message(response.message, true); }
            else $('#zeroCreateMessage').removeClass('d-none').addClass('alert alert-danger').text(response.message || 'Gagal menyimpan barang.');
        } catch (error) {
            $('#zeroCreateMessage').removeClass('d-none').addClass('alert alert-danger').text('Gagal menyimpan barang. Silakan coba kembali.');
        } finally {
            busy = false; controls();
            if (created) {
                $('#zeroCreateModal').modal('hide'); form.reset();
                $('#zeroSearch').val(created.kode_barang); page = 1; loadPage();
            }
        }
    });
    function printSelected(mode) {
        if (busy || loading || !selected.size) return;
        var data = payload({selected_ids: JSON.stringify(Array.from(selected.keys())), print_mode: mode});
        var form = $('<form method="post" target="_blank">').attr('action', config.base + 'print-selected');
        Object.keys(data).forEach(function (key) { form.append($('<input type="hidden">').attr('name', key).val(data[key])); });
        $('body').append(form); form[0].submit(); form.remove();
    }
    $('#zeroSearchForm').on('submit', function (event) { event.preventDefault(); if (!busy && !loading) { page = 1; loadPage(); } });
    $('#zeroRefresh').on('click', loadPage);
    $('#zeroPrev').on('click', function () { if (!busy && !loading && page > 1) { page--; loadPage(); } });
    $('#zeroNext').on('click', function () { if (!busy && !loading && page < pages) { page++; loadPage(); } });
    $('#zeroQrRows').on('change', '.zero-item-check', function () {
        var id = String($(this).attr('data-id'));
        if (this.checked) {
            if (selected.size >= 200 && !selected.has(id)) { this.checked = false; message('Maksimal 200 barang per cetak.', false); return; }
            var row = rows.find(function (item) { return String(item.id) === id; }); if (row) selected.set(id, row);
        } else selected.delete(id);
        controls();
    });
    $('#zeroCheckPage').on('change', function () {
        var checked = this.checked;
        var newCount = rows.filter(function (row) { return !selected.has(String(row.id)); }).length;
        if (checked && selected.size + newCount > 200) { message('Pilihan melebihi 200 barang. Kurangi centang terlebih dahulu.', false); controls(); return; }
        rows.forEach(function (row) { if (checked) selected.set(String(row.id), row); else selected.delete(String(row.id)); }); controls();
    });
    $('#zeroQrRows').on('click', '.zero-row-action', function () {
        var id = String($(this).attr('data-id')), action = $(this).attr('data-action');
        if (action === 'generate') generate([id]);
        else { var row = rows.find(function (item) { return String(item.id) === id; }); if (action === 'delete') deleteItem(row); else if (row) preview(row); }
    });
    $('#zeroGenerateSelected').on('click', function () { generate(Array.from(selected.keys())); });
    $('#zeroSelectedModal').on('show.bs.modal', renderSelected);
    $('#zeroSelectedRows').on('click', '.zero-remove', function () { selected.delete(String($(this).attr('data-id'))); renderSelected(); });
    $('#zeroClearSelected').on('click', function () { selected.clear(); controls(); });
    $('#zeroPrintCards, #zeroModalPrintCards').on('click', function () { printSelected('cards'); });
    $('#zeroPrintList, #zeroModalPrintList').on('click', function () { printSelected('list'); });
    loadPage();
});
