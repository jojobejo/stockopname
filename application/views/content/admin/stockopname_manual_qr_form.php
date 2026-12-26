    <div class="modal fade" id="modalManualQr" tabindex="-1" role="dialog" aria-labelledby="modalManualQrTitle" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form class="modal-content" id="formManualQr" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalManualQrTitle">QR Manual Master Opname</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Daftarkan barang untuk dipindai pada Input Opname. Stok buku awal 0, lot otomatis 0. Gunakan pcs sampai dimensi barang tersedia.</p>
                    <div class="form-group"><label for="manualQrKode">Kode barang</label><input class="form-control" id="manualQrKode" name="kode_barang" maxlength="50" required></div>
                    <div class="form-group"><label for="manualQrNama">Nama barang</label><input class="form-control" id="manualQrNama" name="nama_barang" maxlength="255" required></div>
                    <div class="form-group"><label for="manualQrExpired">Expired date</label><input type="date" class="form-control" id="manualQrExpired" name="expired_date" required></div>
                    <div class="alert d-none" id="manualQrMessage" role="status"></div>
                    <div id="manualQrResult" class="text-center d-none">
                        <img id="manualQrImage" class="img-fluid" style="max-width:260px" alt="QR manual master opname">
                        <p id="manualQrSummary" class="mt-2"></p>
                        <a id="manualQrDownload" class="btn btn-outline-primary btn-sm" download="qr-manual.png">Unduh QR</a>
                        <a id="manualQrPrint" class="btn btn-outline-info btn-sm" target="_blank" rel="noopener">Cetak QR</a>
                        <a class="btn btn-success btn-sm" href="<?= base_url('admin/stockopname/input') ?>">Buka Input Opname</a>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-info" id="btnSaveManualQr">Simpan &amp; Buat QR</button>
                </div>
            </form>
        </div>
    </div>

<script>
window.addEventListener('load', function () {
    var masterActionToken = <?= json_encode($master_action_token ?? '') ?>;
    function ajaxMessage(xhr, fallback) { return xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : fallback; }
    var manualQrBusy = false;
    $('#modalManualQr').on('hide.bs.modal', function (e) { if (manualQrBusy) { e.preventDefault(); } });
    $('#formManualQr').on('input change', 'input', function () {
        $('#manualQrResult, #manualQrMessage').addClass('d-none');
    });
    $('#formManualQr').on('submit', function (e) {
        e.preventDefault();
        if (manualQrBusy || !this.reportValidity()) { return; }
        manualQrBusy = true;
        var form = this;
        $('#manualQrResult, #manualQrMessage').addClass('d-none');
        var payload = $(form).serializeArray();
        payload.push({name: 'action_token', value: masterActionToken});
        $(form).find('input, button').prop('disabled', true);
        $.ajax({
            url: '<?= base_url('admin/stockopname/master_opname/manual-qr') ?>',
            type: 'POST', dataType: 'json', data: $.param(payload),
            success: function (res) {
                $('#manualQrMessage').removeClass('d-none alert-danger alert-success')
                    .addClass(res.status ? 'alert-success' : 'alert-danger').text(res.message || 'Gagal menyimpan QR manual.');
                if (!res.status) { return; }
                var data = res.data;
                $('#manualQrImage').attr('src', data.qr_url);
                $('#manualQrDownload').attr('href', data.qr_url);
                $('#manualQrPrint').attr('href', '<?= base_url('admin/stockopname/master_opname/print-qrcode/') ?>' + encodeURIComponent(data.id));
                $('#manualQrSummary').text(data.kode_barang + ' / ' + data.nama_barang + ' / ' + data.expired_date);
                $('#manualQrResult').removeClass('d-none');
                $('#btnRefreshMasterBarang').trigger('click');
            },
            error: function (xhr) {
                $('#manualQrMessage').removeClass('d-none alert-success').addClass('alert-danger')
                    .text(ajaxMessage(xhr, 'Server gagal menyimpan QR manual.'));
            },
            complete: function () { manualQrBusy = false; $(form).find('input, button').prop('disabled', false); }
        });
    });


});
</script>
