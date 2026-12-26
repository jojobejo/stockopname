<?php defined('BASEPATH') or exit('No direct script access allowed');
$hasilToken = $this->session->userdata('hasil_action_token');
if (!$hasilToken) { $hasilToken = bin2hex(random_bytes(32)); $this->session->set_userdata('hasil_action_token', $hasilToken); }
$hasilEsc = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
?>
<div id="hasilOpnamePanel" class="card mb-3" data-base="<?= base_url() ?>" data-token="<?= $hasilEsc($hasilToken) ?>"
 data-csrf-name="<?= $hasilEsc($this->config->item('csrf_protection') ? $this->security->get_csrf_token_name() : '') ?>"
 data-csrf-hash="<?= $hasilEsc($this->config->item('csrf_protection') ? $this->security->get_csrf_hash() : '') ?>">
 <div class="card-header d-flex flex-wrap align-items-center" style="gap:10px"><strong>Stockopname Result — Hasil Tersimpan</strong>
  <label class="mb-0 ml-auto" for="hasilJenis">Sumber result</label>
  <select id="hasilJenis" class="custom-select custom-select-sm" style="width:150px"><option value="awal">Hasil Awal</option><option value="adjustment">Adjustment</option></select>
  <select id="hasilBatch" aria-label="Pilih batch hasil" class="custom-select custom-select-sm" style="max-width:420px"><option value="">Belum ada hasil</option></select>
 </div>
 <div class="card-body">
  <div id="hasilNotice" role="status" class="alert alert-info">Memuat daftar hasil opname…</div>
  <div id="hasilMeta" class="text-muted mb-3"></div>
  <div id="hasilResult" hidden>
   <div class="row">
   <?php foreach (['compare_all'=>'All Barang', 'compare_lot'=>'By Expired Date'] as $key=>$label): ?>
    <div class="col-md-6 mb-3"><div class="border rounded p-3"><strong><?= $label ?></strong><p class="text-muted mb-2" data-hasil-percent="<?= $key ?>"></p><div style="height:260px"><canvas id="hasilChart_<?= $key ?>" role="img" aria-label="Grafik donat <?= $label ?>"></canvas></div></div></div>
   <?php endforeach; ?>
   </div>
   <?php foreach ([1,2] as $team): ?>
   <div class="border rounded p-3 mb-3" style="border-left:4px solid <?= $team === 1 ? '#16a34a' : '#f59e0b' ?>!important">
    <strong>Result Tim <?= $team ?></strong><div class="row mt-3" data-hasil-team="<?= $team ?>">
    <?php foreach (['progress_input'=>'Progress Hasil Input Opname','compare_all'=>'Compare All Barang','compare_lot'=>'Compare By Expired Date'] as $key=>$label): ?>
     <div class="col-md-4 mb-2"><div class="border rounded p-3 h-100 bg-light" data-hasil-metric="<?= $key ?>"><small class="text-uppercase text-muted font-weight-bold"><?= $label ?></small><div class="h2 font-weight-bold my-2 hasil-percent">0%</div><div class="hasil-counts"></div></div></div>
    <?php endforeach; ?>
    </div>
   </div>
   <?php endforeach; ?>
  </div>
  <?php if (!empty($hasil_show_table)): ?>
  <h2 class="h5 mt-4">Data Input Hasil Terpilih</h2><div class="table-responsive"><table id="hasilInputTable" class="table table-bordered table-striped w-100"><thead><tr>
  <?php foreach (['Kode Barang','Nama Barang','Expired Date','Qty','Qty Pcs','Qty Box','Input By','Wilayah','Tim Opname'] as $header): ?><th><?= $header ?></th><?php endforeach; ?>
  </tr></thead><tbody></tbody></table></div>
  <?php endif; ?>
 </div>
</div>
<script src="<?= base_url('assets/plugins/chart.js/Chart.min.js') ?>"></script>
<script src="<?= base_url('assets/js/stockopname-hasil.js') ?>"></script>
