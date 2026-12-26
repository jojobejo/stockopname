<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<body class="hold-transition sidebar-mini"><div class="wrapper">
<?php $this->load->view('partial/main/navbar.php'); $this->load->view('partial/main/sidebar.php'); ?>
<div class="content-wrapper">
 <section class="content-header"><div class="container-fluid d-flex justify-content-between align-items-center">
  <h1>Adjustment Opname</h1><a class="btn btn-outline-secondary" href="<?= base_url('admin/stockopname/monitoring') ?>">Monitoring</a>
 </div></section>
 <section class="content"><div class="container-fluid">
  <div class="card"><div class="card-header"><strong>Import Excel Adjustment</strong></div><div class="card-body">
   <p>Import menjadi hasil baru dan dibandingkan dengan stok buku + pending pada hasil awal yang dipilih. Setiap file berisi seluruh data adjustment untuk batch tersebut.</p>
   <form id="hasilImportForm" enctype="multipart/form-data">
    <div class="row">
     <div class="col-md-5 form-group"><label for="hasilAwal">Stok buku dari hasil awal</label><select id="hasilAwal" name="awal_id" class="form-control" required><option value="">Simpan hasil awal di Monitoring terlebih dahulu</option></select></div>
     <div class="col-md-5 form-group"><label for="hasilFile">File Excel (.xlsx, maksimal 5 MB)</label><input class="form-control" id="hasilFile" name="file" type="file" accept=".xlsx" required></div>
     <div class="col-md-2 form-group d-flex align-items-end"><button class="btn btn-primary" type="submit">Import Adjustment</button></div>
    </div>
   </form>
   <a class="btn btn-outline-success btn-sm" href="<?= base_url('admin/stockopname/adjustment-opname/template') ?>">Download Template Excel</a>
   <p class="text-muted mt-2 mb-0">Header: Kode Barang | Nama Barang | Expired Date | Qty | Qty Pcs | Qty Box | Input By | Wilayah | Tim Opname. Qty = total pcs; Tim Opname = 1 atau 2. Tanggal: YYYY-MM-DD / DD/MM/YYYY / tanggal Excel. Angka nol diterima sebagai hasil hitung; kode barang diformat sebagai teks.</p>
  </div></div>
  <?php $this->load->view('content/admin/stockopname_hasil_panel.php', ['hasil_show_table'=>true]); ?>
 </div></section>
</div>
