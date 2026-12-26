(function () {
    'use strict';
    window.addEventListener('load', function () {
        var root = document.getElementById('hasilOpnamePanel');
        if (!root) return;
        var $ = window.jQuery, base = root.dataset.base, batches = [], charts = {}, table, request = 0;
        var csrf = {name: root.dataset.csrfName, hash: root.dataset.csrfHash};
        var selected = $('#hasilBatch'), jenis = $('#hasilJenis');
        function number(value) { return Number(value || 0).toLocaleString('id-ID'); }
        function percent(value) { return Number(value || 0).toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '%'; }
        function notice(message, error) {
            $('#hasilNotice').prop('hidden', !message).toggleClass('alert-danger', !!error).toggleClass('alert-info', !error).text(message || '');
        }
        function draw(metric, data) {
            $('[data-hasil-percent="' + metric + '"]').text(percent(data.persen_match) + ' match; Tim 1 atau Tim 2 — Match: ' + number(data.match) + ', Not Match: ' + number(data.not_match));
            if (charts[metric]) charts[metric].destroy();
            charts[metric] = new Chart(document.getElementById('hasilChart_' + metric), {
                type: 'doughnut',
                data: {labels: ['Match', 'Not Match'], datasets: [{data: [data.match, data.not_match], backgroundColor: [metric === 'compare_all' ? '#2563eb' : '#0f766e', '#f59e0b'], borderWidth: 0}]},
                options: {responsive: true, maintainAspectRatio: false, cutoutPercentage: 62, legend: {position: 'bottom'}, animation: {duration: 250}}
            });
        }
        function loadResult() {
            var id = selected.val(), current = ++request;
            $('#hasilResult').prop('hidden', true); $('#hasilMeta').text('');
            if (table) table.ajax.reload();
            if (!id) { notice('Belum ada ' + (jenis.val() === 'awal' ? 'hasil awal. Gunakan tombol Simpan Hasil Stock Opname di Monitoring.' : 'hasil adjustment. Import Excel setelah memilih hasil awal.')); return; }
            notice('Memuat result…');
            $.getJSON(base + 'admin/stockopname/hasil/result', {id: id}).done(function (res) {
                if (current !== request) return;
                if (!res.status) { notice(res.message, true); return; }
                var batch = res.data, summary = batch.summary || {};
                notice('');
                $('#hasilMeta').text('#' + batch.id + ' ' + batch.nama + ' | ' + batch.created_at + ' | Oleh: ' + batch.created_by + ' | Baris input: ' + number(batch.jumlah_input) +
                    (batch.awal_id ? ' | Pembanding hasil awal #' + batch.awal_id : ' | Master buku: ' + number(batch.jumlah_master) + ' | Pending: ' + number(batch.jumlah_pending)) +
                    (batch.filename ? ' | File: ' + batch.filename : ''));
                $('#hasilResult').prop('hidden', false);
                ['compare_all', 'compare_lot'].forEach(function (metric) { draw(metric, (summary.overall || {})[metric] || {match: 0, not_match: 0}); });
                [1, 2].forEach(function (team) {
                    var card = $('[data-hasil-team="' + team + '"]'), data = summary['team_' + team] || {};
                    ['progress_input', 'compare_all', 'compare_lot'].forEach(function (metric) {
                        var value = data[metric] || {}, target = card.find('[data-hasil-metric="' + metric + '"]');
                        target.find('.hasil-percent').text(percent(metric === 'progress_input' ? value.persen_input : value.persen_match));
                        target.find('.hasil-counts').text(metric === 'progress_input' ? 'Input: ' + number(value.input) + ' / Total: ' + number(value.total) : 'Match: ' + number(value.match) + ' / Not Match: ' + number(value.not_match));
                    });
                });
            }).fail(function () { if (current === request) notice('Result gagal dimuat. Muat ulang halaman dan periksa sesi login.', true); });
        }
        function fillBatches(preferId) {
            var old = preferId || selected.val();
            selected.empty();
            batches.filter(function (batch) { return batch.jenis === jenis.val(); }).forEach(function (batch) {
                selected.append($('<option>').val(batch.id).text('#' + batch.id + ' ' + batch.nama + ' — ' + batch.created_at));
            });
            if (old && selected.find('option').toArray().some(function (option) { return option.value === String(old); })) selected.val(String(old));
            loadResult();
        }
        function reload(preferId) {
            return $.getJSON(base + 'admin/stockopname/hasil/batches').done(function (res) {
                if (!res.status) { notice(res.message, true); return; }
                batches = res.data || [];
                var awal = $('#hasilAwal'), old = awal.val();
                awal.empty().append($('<option>').val('').text('Pilih hasil awal sebagai stok buku pembanding'));
                batches.filter(function (batch) { return batch.jenis === 'awal'; }).forEach(function (batch) {
                    awal.append($('<option>').val(batch.id).text('#' + batch.id + ' ' + batch.nama + ' — ' + batch.created_at));
                });
                if (old) awal.val(old);
                if (preferId) {
                    var preferred = batches.find(function (batch) { return String(batch.id) === String(preferId); });
                    if (preferred) jenis.val(preferred.jenis);
                }
                fillBatches(preferId);
            }).fail(function () { notice('Daftar hasil gagal dimuat. Periksa koneksi dan sesi login.', true); });
        }
        function mutate(url, data, button) {
            data.append('action_token', root.dataset.token);
            if (csrf.name) data.append(csrf.name, csrf.hash);
            button.prop('disabled', true); notice('Menyimpan data, mohon tunggu…');
            return $.ajax({url: base + url, method: 'POST', data: data, processData: false, contentType: false}).done(function (res) {
                if (res.csrf) csrf = res.csrf;
                if (!res.status) { notice(res.message || 'Penyimpanan gagal.', true); return; }
                if (url.indexOf('/import') !== -1) $('#hasilFile').val('');
                reload(res.data.id);
            }).fail(function (xhr) { notice((xhr.responseJSON || {}).message || 'Penyimpanan gagal. Periksa sesi atau koneksi; lihat daftar hasil sebelum mencoba ulang.', true); })
                .always(function () { button.prop('disabled', false); });
        }
        $('#btnSimpanHasilOpname').on('click', function () {
            var name = window.prompt('Nama hasil awal. Seluruh input opname, master buku, dan pending saat ini akan disimpan.', 'Hasil Awal ' + new Date().toLocaleString('id-ID'));
            if (name === null) return;
            name = name.trim();
            if (!name || name.length > 150) { notice('Nama hasil wajib diisi, maksimal 150 karakter.', true); return; }
            var data = new FormData(); data.append('nama', name);
            mutate('admin/stockopname/hasil/save', data, $(this));
        });
        $('#hasilImportForm').on('submit', function (event) {
            event.preventDefault();
            mutate('admin/stockopname/adjustment-opname/import', new FormData(this), $(this).find('button[type="submit"]'));
        });
        jenis.on('change', function () { fillBatches(); }); selected.on('change', loadResult);
        if ($('#hasilInputTable').length) {
            var text = $.fn.dataTable.render.text();
            table = $('#hasilInputTable').DataTable({processing: true, serverSide: true, pageLength: 10, lengthMenu: [10, 25, 50, 100],
                ajax: function (data, callback) {
                    var id = selected.val();
                    if (!id) { callback({draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: []}); return; }
                    data.id = id;
                    $.getJSON(base + 'admin/stockopname/hasil/rows', data).done(function (res) {
                        if (res.status === false) { notice(res.message, true); callback({draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: []}); return; }
                        callback(res);
                    }).fail(function () { notice('Daftar input gagal dimuat.', true); callback({draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: []}); });
                },
                columns: ['kode_barang', 'nama_barang', 'expired_date', 'qty', 'qty_pcs', 'qty_box', 'input_by', 'wilayah', 'tim_opname'].map(function (key) { return {data: key, defaultContent: '', render: text}; })
            });
        }
        reload();
    });
}());
