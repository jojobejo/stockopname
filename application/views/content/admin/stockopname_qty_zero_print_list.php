<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= html_escape($page_title ?? 'Daftar Barang Qty 0') ?></title>
<style>
body{font:14px Arial,sans-serif;margin:24px;color:#111}table{width:100%;border-collapse:collapse}th,td{border:1px solid #666;padding:8px;text-align:left;vertical-align:middle}th{background:#eee}img{width:90px;height:90px;object-fit:contain}.toolbar{display:flex;justify-content:space-between;align-items:center;gap:16px}button{padding:10px 20px;cursor:pointer}thead{display:table-header-group}tr{break-inside:avoid}td{overflow-wrap:anywhere}@page{size:A4 landscape;margin:12mm}@media print{body{margin:0}.no-print{display:none}}
</style></head><body>
<div class="toolbar"><div><h1><?= html_escape($print_heading ?? 'Barang Qty 0 Terpilih') ?></h1><p><?= html_escape($print_description ?? '') ?></p></div><button class="no-print" onclick="window.print()">Print</button></div>
<table><thead><tr><th>No.</th><th>Kode Barang</th><th>Nama Barang</th><th>Expired Date</th><th>Lot</th><th>Qty Buku</th><th>QR</th></tr></thead><tbody>
<?php foreach (($items ?? []) as $index => $item): $row = $item['barang']; ?>
<tr><td><?= $index + 1 ?></td><td><?= html_escape($row['kode_barang']) ?></td><td><?= html_escape($row['nama_barang']) ?></td><td><?= html_escape($row['expired_date']) ?></td><td><?= html_escape($row['no_lot']) ?></td><td><?= (int)$row['qty'] ?></td><td><img src="<?= html_escape($item['qrcode']['url']) ?>" alt="QR <?= html_escape($row['kode_barang']) ?>"></td></tr>
<?php endforeach; ?>
</tbody></table></body></html>
