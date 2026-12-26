<body class="hold-transition sidebar-mini">
<div class="wrapper">
    <?php $this->load->view('partial/main/navbar'); ?>
    <?php $this->load->view('partial/main/sidebar'); ?>
    <div class="content-wrapper">
        <section class="content-header"><div class="container-fluid"><h1>QR Manual Stockopname</h1></div></section>
        <section class="content"><div class="container-fluid">
            <div class="card"><div class="card-body">
                <p>Daftarkan kode barang, nama barang, dan expired date untuk membuat QR dan master opname.</p>
                <button class="btn btn-info" type="button" data-toggle="modal" data-target="#modalManualQr"><i class="fas fa-qrcode"></i> QR Manual</button>
                <a class="btn btn-outline-info" href="<?= base_url('admin/stockopname/master_opname/qty-zero') ?>">Daftar Barang Qty 0 &amp; Print QR</a>
                <a class="btn btn-outline-secondary" href="<?= base_url('admin/stockopname/input') ?>">Kembali ke Input Opname</a>
            </div></div>
        </div></section>
    </div>
    <?php $this->load->view('content/admin/stockopname_manual_qr_form'); ?>
</div>
