<?php
$pageHeading = $page_heading ?? 'Master Opname';
$tableTitle = $table_title ?? 'Data Master Opname';
$routeBase = $route_base ?? 'admin/stockopname/master_opname';
$qrcodeRouteBase = $qrcode_route_base ?? 'admin/stockopname/qrcode';
$showQtyZeroWidget = !empty($show_qty_zero_widget);
$showResetQrcode = !isset($show_reset_qrcode) || !empty($show_reset_qrcode);
$showStockCardRangePrint = !empty($show_stock_card_range_print);
$qtyZeroCount = (int)($qty_zero_count ?? 0);
$isSuperadmin = !empty($is_superadmin);
$canViewMasterOpname = isset($can_view_master_opname) ? !empty($can_view_master_opname) : ($isSuperadmin || !empty($is_admin_stockopname));
$canViewMasterBarang = isset($can_view_master_barang) ? !empty($can_view_master_barang) : ($isSuperadmin || !empty($is_admin_stockopname_logistik));
$showBothTabs = ($canViewMasterOpname && $canViewMasterBarang);
$isQtyZeroPage = !empty($is_qty_zero_page);
?>
<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="<?php echo base_url('assets/images/Karisma.png') ?>" alt="Karisma Logo" height="150" width="300">
    </div>

    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>

    <div class="content-wrapper master-barang-page">
<?php if ($canViewMasterBarang) : ?>
<?php $this->load->view('content/admin/stockopname_zahir_status'); ?>
<?php endif; ?>
        <section class="content-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-sm-7">
                        <h1 class="m-0"><?= html_escape($pageHeading) ?></h1>
                    </div>
                    <div class="col-sm-5 text-sm-right mt-2 mt-sm-0">
                        <a href="<?= base_url('admin/stockopname') ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Stockopname
                        </a>
                        <a href="<?= base_url('admin/stockopname/input') ?>" class="btn btn-success btn-sm">
                            <i class="fas fa-mobile-alt"></i> Input Opname
                        </a>
                        <?php if ($isQtyZeroPage) : ?>
                            <a href="<?= base_url('admin/stockopname/master_opname') ?>" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-boxes"></i> Qty Aktif
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($can_use_manual_qr) && !$isQtyZeroPage) : ?>
                            <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalManualQr">
                                <i class="fas fa-qrcode"></i> QR Manual
                            </button>
                        <?php endif; ?>
                        <?php if ($canViewMasterOpname) : ?>
                            <button type="button" class="btn btn-primary btn-sm" id="btnRefreshMasterBarang">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <?php if ($showBothTabs || $canViewMasterBarang || $isSuperadmin) : ?>
        <nav class="px-3" aria-label="Data master stock opname"><ul class="nav nav-tabs" id="masterDataTabs" role="tablist">
            <?php if ($canViewMasterOpname) : ?>
                <li class="nav-item"><a class="nav-link active" id="tab-master-opname" data-toggle="tab" href="#data-master-opname" role="tab" aria-controls="data-master-opname" aria-selected="true">Data Master Opname</a></li>
            <?php endif; ?>
            <?php if ($canViewMasterBarang) : ?>
                <li class="nav-item"><a class="nav-link <?= !$canViewMasterOpname ? 'active' : '' ?>" id="tab-master-barang" data-toggle="tab" href="#data-master-barang" role="tab" aria-controls="data-master-barang" aria-selected="<?= !$canViewMasterOpname ? 'true' : 'false' ?>">Data Master Barang</a></li>
            <?php endif; ?>
            <?php if ($isSuperadmin && !$isQtyZeroPage) : ?>
                <li class="nav-item"><a class="nav-link" id="tab-master-qty-zero" data-toggle="tab" href="#data-master-qty-zero" role="tab" aria-controls="data-master-qty-zero" aria-selected="false">Data Master Opname Qty 0</a></li>
            <?php endif; ?>
            <?php if ($isSuperadmin && !$isQtyZeroPage) : ?>
                <li class="nav-item"><a class="nav-link" id="tab-master-duplicates" data-toggle="tab" href="#data-master-duplicates" role="tab" aria-controls="data-master-duplicates" aria-selected="false">Duplikasi Master Opname</a></li>
            <?php endif; ?>
        </ul></nav>
        <?php endif; ?>
        <div class="tab-content">
        <?php if ($isSuperadmin && !$isQtyZeroPage) : ?>
        <div class="tab-pane fade" id="data-master-duplicates" role="tabpanel" aria-labelledby="tab-master-duplicates">
            <?php $this->load->view('content/admin/stockopname_duplicates', ['master_action_token' => $master_action_token ?? '']); ?>
        </div>
        <?php endif; ?>
        <?php if ($isSuperadmin && !$isQtyZeroPage) : ?>
        <div class="tab-pane fade" id="data-master-qty-zero" role="tabpanel" aria-labelledby="tab-master-qty-zero">
            <?php $this->load->view('content/admin/stockopname_master_qty_zero', ['master_action_token'=>$master_action_token ?? '']); ?>
        </div>
        <?php endif; ?>
        <?php if ($canViewMasterOpname) : ?>
        <div class="tab-pane fade show active" id="data-master-opname" role="tabpanel" aria-labelledby="tab-master-opname">
        <section class="content">
            <div class="container-fluid">
                <style>
                    .master-barang-page{background:#f5f7fb}.mb-panel{background:#fff;border:1px solid #e1e7ef;border-radius:8px;box-shadow:0 8px 22px rgba(16,24,40,.06)}
#data-master-opname .mb-panel, #data-master-opname .card, #data-master-opname .mb-stat, #data-master-opname .mb-bulk-action { margin: 2px !important; }
#data-master-opname .row { margin-left: -2px !important; margin-right: -2px !important; }
#data-master-opname [class*="col-"] { padding-left: 2px !important; padding-right: 2px !important; margin-bottom: 4px !important; }
                    .mb-panel-header{padding:14px 16px;border-bottom:1px solid #e8edf3;display:flex;align-items:center;justify-content:space-between;gap:10px}.mb-panel-title{font-weight:700;color:#1f2937;margin:0;font-size:16px}
                    .mb-stat{min-height:96px;padding:16px;border-radius:8px;border:1px solid #e1e7ef;background:#fff;border-left:4px solid #0f766e}.mb-stat-label{font-size:12px;text-transform:uppercase;color:#64748b;font-weight:700}.mb-stat-value{font-size:28px;font-weight:800;color:#111827;line-height:1.1;margin-top:8px}.mb-stat-meta{font-size:12px;color:#6b7280;margin-top:6px}
                    .mb-stat.filter-card{width:100%;text-align:left;cursor:pointer;transition:border-color .15s ease,box-shadow .15s ease,transform .15s ease}.mb-stat.filter-card:hover{border-color:#94a3b8;box-shadow:0 10px 24px rgba(16,24,40,.1);transform:translateY(-1px)}.mb-stat.filter-card.active{border-color:#0f766e;box-shadow:0 0 0 3px rgba(15,118,110,.14),0 8px 22px rgba(16,24,40,.08)}
                    .mb-bulk-action{min-height:96px;width:100%;border-radius:8px;border:1px solid #0f766e;background:#0f766e;color:#fff;display:flex;align-items:center;justify-content:center;gap:10px;font-weight:800;transition:background .15s ease,box-shadow .15s ease,transform .15s ease}.mb-bulk-action:hover{background:#115e59;color:#fff;box-shadow:0 10px 24px rgba(15,118,110,.22);transform:translateY(-1px)}.mb-bulk-action:disabled{cursor:not-allowed;opacity:.7;transform:none}.mb-print-widget{align-items:flex-start;flex-direction:column;text-align:left;padding:16px;border-left:4px solid #111827}.mb-print-widget i{font-size:20px;margin-right:0}.mb-print-widget-title{font-size:15px;line-height:1.2}.mb-print-widget-meta{font-size:12px;opacity:.86;font-weight:700}
                    .mb-filter{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:10px}.mb-filter #mbSearch{min-width:240px;flex:1 1 240px}.mb-select-filter{display:inline-flex;align-items:center;gap:6px;margin:0;padding:5px 9px;border:1px solid #cbd5e1;border-radius:4px;background:#f8fafc;color:#334155;font-size:12px;font-weight:700;white-space:nowrap;cursor:pointer}.mb-select-filter input{margin:0}.mb-selected-count{font-weight:800}.mb-table-wrap{padding:16px}.mb-badge{display:inline-flex;align-items:center;border-radius:999px;padding:4px 9px;font-size:12px;font-weight:700;white-space:nowrap}.mb-badge.ready{background:#dcfce7;color:#166534}.mb-badge.pending{background:#ffedd5;color:#9a3412}
                    .mb-preview-box{border:1px dashed #cbd5e1;border-radius:8px;min-height:176px;display:flex;align-items:center;justify-content:center;background:#f8fafc;overflow:hidden}.mb-preview-box img{max-width:100%;max-height:220px;object-fit:contain}.mb-preview-placeholder{color:#64748b;font-size:13px}.mb-asset-path{font-size:11px;color:#64748b;word-break:break-all}.mb-print-qrcode{display:flex;align-items:center;justify-content:center;width:100%;min-height:42px;font-weight:800}.table td,.table th{vertical-align:middle}.btn i{margin-right:5px}.mb-actions{display:flex;flex-wrap:wrap;gap:6px}.mb-actions .btn{white-space:nowrap}.mb-icon-btn{width:31px;height:31px;display:inline-flex;align-items:center;justify-content:center;padding:0}.mb-icon-btn i{margin-right:0}.table-hover tbody tr.master-row-selected,.table-hover tbody tr.master-row-selected:hover{background:#dcfce7}
                    .asset-card{width:100%;max-width:360px;margin:0 auto;background:#fff;border:1px solid #111827;color:#111827;font-family:Arial,Helvetica,sans-serif;text-align:center}.asset-card-header{padding:9px 10px 0}.asset-card-kicker{font-size:12px;font-weight:800;line-height:1.15}.asset-card-location{font-size:15px;font-weight:800;line-height:1.2;margin-top:3px}.asset-card-location:after{content:"";display:block;border-top:1px solid #111827;margin:2px -10px 0}.asset-card-description{border-bottom:1px solid #111827;padding:9px 10px 11px}.asset-card-description-title{font-size:12px;font-weight:800;margin-bottom:4px}.asset-card-description-text{font-size:15px;font-weight:800;line-height:1.25;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}.asset-card-meta{margin-top:6px;font-size:11px;font-weight:700;line-height:1.35;color:#6b7280}.asset-card-meta div{word-break:break-word}.asset-card-qr{display:flex;align-items:center;justify-content:center;min-height:178px;margin:11px 0 2px}.asset-card-qr img{width:172px;height:172px;object-fit:contain}.asset-card-qr-empty{width:172px;height:172px;border:1px dashed #6b7280;display:flex;align-items:center;justify-content:center;padding:12px;color:#4b5563;font-size:12px;line-height:1.25}.asset-card-date{border-bottom:1px solid #111827;padding:8px 10px;font-size:13px;font-weight:800}.asset-card-signature{display:grid;grid-template-columns:1fr 1fr;min-height:82px}.asset-card-signature div{display:flex;align-items:flex-start;justify-content:center;padding-top:10px;font-size:13px;font-weight:800}.asset-card-signature div+div{border-left:1px solid #111827}.asset-card-empty{min-height:300px;border:1px dashed #cbd5e1;border-radius:8px;background:#f8fafc;display:flex;align-items:center;justify-content:center;text-align:center;color:#64748b;padding:24px;font-weight:700}.no-print{print-color-adjust:exact;-webkit-print-color-adjust:exact}
                    .qr-progress-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}.qr-progress-meta span{border:1px solid #e1e7ef;border-radius:6px;padding:6px 10px;background:#f8fafc;font-size:12px;color:#334155;font-weight:700}.qr-progress-meta span.is-running{border-color:#99f6e4;background:#ecfdf5;color:#0f766e}.qr-action-row{display:flex;flex-wrap:wrap;gap:8px}.qr-failed-list{max-height:220px;overflow:auto;border:1px solid #e8edf3;border-radius:8px}.qr-failed-list table{margin-bottom:0}.progress{height:18px;border-radius:8px;background:#e5e7eb;overflow:hidden;position:relative}.progress-bar{font-size:11px;font-weight:800;transition:width .35s ease;background-size:18px 18px}.qr-progress-track.is-running:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,transparent,rgba(255,255,255,.55),transparent);transform:translateX(-100%);animation:qrTrackSweep 1.05s linear infinite}.qr-progress-bar.is-running{background-image:linear-gradient(45deg,rgba(255,255,255,.25) 25%,transparent 25%,transparent 50%,rgba(255,255,255,.25) 50%,rgba(255,255,255,.25) 75%,transparent 75%,transparent);animation:qrStripeMove .75s linear infinite}.qr-pulse{display:inline-flex;align-items:center;gap:6px}.qr-pulse:before{content:"";width:7px;height:7px;border-radius:999px;background:#10b981;box-shadow:0 0 0 0 rgba(16,185,129,.45);animation:qrPulse 1.1s ease-out infinite}@keyframes qrStripeMove{from{background-position:0 0}to{background-position:18px 0}}@keyframes qrTrackSweep{to{transform:translateX(100%)}}@keyframes qrPulse{70%{box-shadow:0 0 0 8px rgba(16,185,129,0)}100%{box-shadow:0 0 0 0 rgba(16,185,129,0)}}
                    @media(max-width:768px){.mb-filter{width:100%;justify-content:flex-start}.mb-filter #mbSearch{width:100%}.mb-panel-header{align-items:flex-start;flex-direction:column}.content-header h1{font-size:22px}.mb-stat-value{font-size:24px}}
                </style>

                <div class="row">
                    <div class="col-12 col-md-6 col-xl-3 mb-3">
                        <div class="mb-stat">
                            <div class="mb-stat-label">Total Data</div>
                            <div class="mb-stat-value" id="qrTotalItem">0</div>
                            <div class="mb-stat-meta">Sumber: stockopname_master_item</div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3 mb-3">
                        <a class="mb-stat d-block" href="<?= base_url('admin/stockopname/master_opname/qty-zero') ?>" style="text-decoration:none">
                            <div class="mb-stat-label">Total Barang Qty 0</div>
                            <div class="mb-stat-value" id="mainQtyZeroTotal"><?= $qtyZeroCount ?></div>
                            <div class="mb-stat-meta">Klik untuk daftar, generate QR, dan print tercentang</div>
                        </a>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3 mb-3">
                        <button type="button" class="mb-stat filter-card" data-qrcode-status="generated">
                            <div class="mb-stat-label">QR Barang Tersedia</div>
                            <div class="mb-stat-value" id="qrDoneItem">0</div>
                            <div class="mb-stat-meta">Klik untuk filter QR barang yang sudah dibuat</div>
                        </button>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3 mb-3">
                        <button type="button" class="mb-stat filter-card" data-qrcode-status="pending">
                            <div class="mb-stat-label">QR Barang Belum Ada</div>
                            <div class="mb-stat-value" id="qrPendingItem">0</div>
                            <div class="mb-stat-meta">Klik untuk filter QR barang yang belum dibuat</div>
                        </button>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3 mb-3" style="display:none">
                        <button type="button" class="mb-stat filter-card" data-qrcode-status="failed">
                            <div class="mb-stat-label">QR Code Gagal</div>
                            <div class="mb-stat-value" id="qrFailedItem">0</div>
                            <div class="mb-stat-meta">Klik untuk filter FAILED</div>
                        </button>
                    </div>
                    <?php if ($showStockCardRangePrint) : ?>
                        <div class="col-12 col-md-6 col-xl-3 mb-3">
                            <button type="button" class="mb-bulk-action mb-print-widget bg-primary border-primary" id="btnPrintStockCardRange">
                                <i class="fas fa-id-card"></i>
                                <span class="mb-print-widget-title">Print Kartu Stock</span>
                                <span class="mb-print-widget-meta">Khusus ID 3075-3267</span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="row">
                    <div class="col-12 mb-3"><div class="mb-panel p-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap:8px">
                            <h2 class="mb-panel-title mb-0">Upload Master Opname</h2>
                            <a href="<?= base_url('admin/stockopname/master_opname/template') ?>" class="btn btn-outline-success btn-sm">
                                <i class="fas fa-download"></i> Download Template CSV
                            </a>
                        </div>
                        <div class="d-flex flex-wrap" style="gap:8px">
                            <button type="button" class="btn btn-primary btn-sm master-upload" data-source="opname_master">
                                <i class="fas fa-file-upload"></i> Upload Master Opname
                            </button>
                            <?php if ($isSuperadmin) : ?>
                                <button type="button" class="btn btn-info btn-sm master-upload" data-source="opname_it">
                                    <i class="fas fa-server"></i> Upload Master Opname IT
                                </button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-success btn-sm" id="btnSyncMasterBarang">
                                <i class="fas fa-sync"></i> Sinkronkan dengan Master Barang
                            </button>
                            <button type="button" class="btn btn-outline-success btn-sm js-export-master-opname">
                                <i class="fas fa-file-excel"></i> Export Excel Master Opname
                            </button>
                            <button type="button" class="btn btn-primary btn-sm" id="btnTambahMaster" data-toggle="modal" data-target="#modalTambahMaster">
                                <i class="fas fa-plus"></i> Tambah Manual Master Opname Buku
                            </button>
                        </div>
                        <div id="masterImportResult" role="status" class="mt-2"></div>
                    </div></div>
                    <div class="col-12 mb-3"><div class="mb-panel p-3">
                        <h2 class="mb-panel-title mb-2">Hapus Data Master Opname</h2>
                        <div class="d-flex flex-wrap" style="gap:8px">
                            <?php if ($isSuperadmin) : ?>
                                <button type="button" class="btn btn-danger btn-sm master-delete" data-scope="all">Hapus Semua Data</button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-outline-danger btn-sm master-delete" data-scope="opname_master">Hapus Data Opname Master</button>
                            <?php if ($isSuperadmin) : ?>
                                <button type="button" class="btn btn-outline-danger btn-sm master-delete" data-scope="opname_it">Hapus Data Opname IT</button>
                            <?php endif; ?>
                        </div>
                    </div></div>
                    <div class="col-12 mb-3">
                        <div class="mb-panel">
                            <div class="mb-panel-header">
                                <h2 class="mb-panel-title">Generate QR Code Opname</h2>
                                <div class="qr-action-row">
                                    <button type="button" class="btn btn-success btn-sm" id="btnGenerateQrBatch">
                                        <i class="fas fa-qrcode"></i> Generate QR Code
                                    </button>
                                    <button type="button" class="btn btn-warning btn-sm" id="btnRetryFailedQr">
                                        <i class="fas fa-redo"></i> Retry Data Gagal
                                    </button>
                                    <?php if ($showResetQrcode) : ?>
                                        <button type="button" class="btn btn-danger btn-sm" id="btnResetQrOpname">
                                            <i class="fas fa-trash-alt"></i> Reset QR &amp; Input
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnRefreshQrStatus">
                                        <i class="fas fa-sync-alt"></i> Refresh Status
                                    </button>
                                </div>
                            </div>
                            <div class="p-3">
                                <div class="progress qr-progress-track" id="qrProgressTrack">
                                    <div class="progress-bar bg-success qr-progress-bar" id="qrProgressBar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="width:0%">0%</div>
                                </div>
                                <div class="qr-progress-meta">
                                    <span id="qrProgressProcessed">Processed: 0 / 0</span>
                                    <span id="qrProgressSuccess">Sukses: 0</span>
                                    <span id="qrProgressFailed">Gagal: 0</span>
                                    <span id="qrProgressStatus">Status: idle</span>
                                    <span>Batch size: 100</span>
                                </div>
                                <div class="qr-failed-list mt-3" id="qrFailedListWrap" style="display:none">
                                    <table class="table table-sm table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Kode Barang</th>
                                                <th>Error</th>
                                                <th>Attempt</th>
                                                <th>Update</th>
                                            </tr>
                                        </thead>
                                        <tbody id="qrFailedListBody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 mb-3">
                        <div class="mb-panel h-100">
                            <div class="mb-panel-header">
                                <h2 class="mb-panel-title"><?= html_escape($tableTitle) ?></h2>
                                <div class="mb-filter">
                            <input type="search" class="form-control form-control-sm" id="mbSearch" placeholder="Cari nama, expired date">
                                    <label for="mbStatusFilter" class="mb-0">Filter Status</label>
                                    <select id="mbStatusFilter" class="form-control form-control-sm" style="max-width:235px">
                                        <option value="">Semua</option>
                                        <option value="generated">Sudah Digenerate</option>
                                        <option value="pending">Belum Digenerate</option>
                                        <option value="mismatch">Tidak Ada Kesesuaian Data</option>
                                    </select>
                                    <button type="button" class="btn btn-success btn-sm js-export-master-opname">
                                        <i class="fas fa-file-excel"></i> Export Excel
                                    </button>
                                </div>
                            </div>
                            <div class="mb-table-wrap">
                                <div class="alert alert-warning py-2 d-none" id="masterSyncNotice" role="status"></div>
                                <table class="table table-sm table-hover table-bordered w-100" id="tableMasterBarang">
                                    <thead>
                                        <tr>
                                            <th>Nama Barang</th>
                                            <th>Expired Date</th>
                                            <th>Qty</th>
                                            <th>Qty Pcs</th>
                                            <th>Qty Box</th><th title="Total pending kelompok nama + expired; jangan dijumlah ulang antar lot">Qty Pending</th><th title="Total kelompok nama + expired">Pending Box</th><th title="Total kelompok nama + expired">Pending Pcs</th>
                                            <th>Status Master Barang</th>
                                            <th class="text-center">#</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>
        </div>
        <?php endif; ?>
        <?php if ($canViewMasterBarang) : ?>
        <div class="tab-pane fade <?= !$canViewMasterOpname ? 'show active' : '' ?>" id="data-master-barang" role="tabpanel" aria-labelledby="tab-master-barang">
            <?php $this->load->view('content/admin/stockopname_master_barang_catalog.php', [
                'embedded' => true,
                'is_superadmin' => $isSuperadmin,
                'master_action_token' => $master_action_token ?? '',
            ]); ?>
        </div>
        <?php endif; ?>
        </div>
    </div>

    <?php if ($canViewMasterOpname) : ?>
    <div class="modal fade" id="modalUploadMasterOpname" tabindex="-1" role="dialog" aria-labelledby="modalUploadMasterTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <form class="modal-content" id="formUploadMasterOpname" enctype="multipart/form-data" autocomplete="off">
                <div class="modal-header bg-primary text-white" id="modalUploadMasterHeader">
                    <h5 class="modal-title" id="modalUploadMasterTitle"><i class="fas fa-file-upload mr-2"></i>Upload Master Opname</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="input_source" id="uploadMasterSource" value="opname_master">

                    <div class="d-flex flex-wrap align-items-center justify-content-between p-3 mb-3 rounded border bg-light" style="gap:10px">
                        <div>
                            <div class="font-weight-bold text-dark">Template CSV Master Opname</div>
                            <small class="text-muted">Gunakan template resmi agar urutan kolom dan format tanggal sesuai standar sistem.</small>
                        </div>
                        <a href="<?= base_url('admin/stockopname/master_opname/template') ?>" class="btn btn-success btn-sm" id="btnDownloadTemplateModal">
                            <i class="fas fa-download"></i> Download Template CSV
                        </a>
                    </div>

                    <div class="alert alert-info mb-3">
                        <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap:6px">
                            <strong><i class="fas fa-clipboard-list mr-1"></i> SOP &amp; Ketentuan Upload Master Opname</strong>
                            <span class="badge badge-dark" id="uploadSourceBadge">Sumber: opname_master</span>
                        </div>
                        <ol class="mb-2 pl-3 small">
                            <li>Unduh dan gunakan template CSV melalui tombol <strong>Download Template CSV</strong> di atas.</li>
                            <li>File wajib berformat <strong><code>.csv</code></strong> (mendukung pemisah koma <code>,</code> maupun titik koma <code>;</code> bawaan Excel Indonesia) dengan ukuran maksimal <strong>5 MB</strong> dan maksimal <strong>10.000 baris</strong> data.</li>
                            <li>Baris pertama (header) wajib persis: <code>kode_barang, nama_barang, qty, qty_box, qty_pcs, expired_date</code>.</li>
                            <li>Kolom <code>qty</code>, <code>qty_box</code>, dan <code>qty_pcs</code> wajib berisi bilangan bulat positif (<code>0</code> s/d <code>2147483647</code>).</li>
                            <li>Kolom <code>expired_date</code> mendukung format <strong><code>YYYY-MM-DD</code></strong> (contoh: <code>2026-12-31</code>) maupun <strong><code>DD/MM/YYYY</code></strong> (contoh: <code>31/12/2026</code>).</li>
                            <li>Baris dengan <code>nama_barang</code> dan <code>expired_date</code> yang sama dalam satu file akan otomatis dikonsolidasi/diakumulasi nilai qty-nya.</li>
                        </ol>
                        <div class="small bg-white border rounded p-2 text-monospace text-dark">
                            kode_barang,nama_barang,qty,qty_box,qty_pcs,expired_date<br>
                            BRG-001,OBAT CONTOH TABLET 500MG,100,2,50,2026-12-31
                        </div>
                    </div>

                    <div class="form-group mb-2">
                        <label for="masterUploadFile" class="font-weight-bold">Pilih Berkas CSV</label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="masterUploadFile" name="file" accept=".csv,text/csv" required>
                            <label class="custom-file-label" for="masterUploadFile" id="masterUploadFileLabel">Pilih file .csv (maks. 5 MB)...</label>
                        </div>
                        <small class="form-text text-muted" id="masterUploadFileMeta">Belum ada file yang dipilih.</small>
                    </div>

                    <div class="progress d-none mb-2" id="modalUploadProgressWrap" style="height:10px">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width:100%"></div>
                    </div>

                    <div id="modalUploadMasterResult" class="mt-2 d-none" role="status" style="white-space:pre-line;max-height:200px;overflow:auto"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitUploadMaster">
                        <i class="fas fa-upload"></i> Proses Upload CSV
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalTambahMaster" tabindex="-1" role="dialog" aria-labelledby="modalTambahMasterTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form class="modal-content" id="formTambahMaster" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTambahMasterTitle"><i class="fas fa-plus-circle mr-1"></i> Tambah Manual Master Opname Buku</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group position-relative">
                        <label for="masterSourceSearch">Cari barang</label>
                        <input type="search" class="form-control" id="masterSourceSearch" placeholder="Ketik nama atau kode barang (minimal 2 karakter)">
                        <div class="list-group master-source-result" id="masterSourceResult" style="display:none"></div>
                        <small class="form-text text-muted">Pilih barang untuk mengisi kode, nama, dan isi per box sesuai Master Barang.</small>
                    </div>
                    <input type="hidden" name="source_id" id="masterSourceId">
                    <div class="alert alert-light border mb-3" id="masterSourceSelected">Pilih barang dari hasil pencarian untuk mengisi data dan dimensi.</div>
                    <div class="row">
                        <div class="col-md-6 form-group"><label>Kode barang</label><input type="text" class="form-control" id="masterKodeBarang" readonly></div>
                        <div class="col-md-6 form-group"><label>Dimensi</label><input type="text" class="form-control" id="masterDimensi" readonly placeholder="P × L × T"></div>
                        <div class="col-12 form-group"><label>Nama barang</label><input type="text" class="form-control" id="masterNamaBarang" readonly></div>
                        <div class="col-md-4 form-group"><label for="masterExpiredDate">Expired date</label><input type="date" class="form-control" name="expired_date" id="masterExpiredDate" required></div>
                        <div class="col-md-4 form-group"><label for="masterNoLot">No. lot (opsional)</label><input type="text" class="form-control" name="no_lot" id="masterNoLot" maxlength="100" placeholder="Boleh dikosongkan"></div>
                        <div class="col-md-2 form-group"><label for="masterQtyPcs">Qty pcs</label><input type="number" class="form-control" name="qty_pcs" id="masterQtyPcs" min="0" step="1" value="0" required></div>
                        <div class="col-md-2 form-group"><label for="masterQtyBox">Qty box</label><input type="number" class="form-control" name="qty_box" id="masterQtyBox" min="0" step="1" value="0" required></div>
                        <div class="col-12 form-group"><label for="masterQtyBuku">Total qty buku (pcs)</label><input type="number" class="form-control" id="masterQtyBuku" value="0" readonly aria-live="polite"></div>
                    </div>
                    <small class="text-muted">Qty buku dihitung otomatis: (Qty box × dimensi) + Qty pcs.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSimpanMaster"><i class="fas fa-save"></i> Simpan Master</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalEditMasterOpname" tabindex="-1" role="dialog" aria-labelledby="modalEditMasterOpnameTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form class="modal-content" id="formEditMasterOpname" autocomplete="off">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalEditMasterOpnameTitle"><i class="fas fa-pencil-alt mr-1"></i> Edit Data Master Opname</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="editMasterOpnameAlert" role="alert"></div>
                    <input type="hidden" name="id" id="editMasterId">
                    <input type="hidden" id="editMasterDimensiVal" value="0">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="editMasterKodeBarang">Kode Barang</label>
                            <input type="text" class="form-control" name="kode_barang" id="editMasterKodeBarang" maxlength="100" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="editMasterDimensiDisplay">Dimensi (Pcs / Box)</label>
                            <input type="text" class="form-control" id="editMasterDimensiDisplay" readonly>
                        </div>
                        <div class="col-12 form-group">
                            <label for="editMasterNamaBarang">Nama Barang</label>
                            <input type="text" class="form-control" name="nama_barang" id="editMasterNamaBarang" maxlength="255" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="editMasterExpiredDate">Expired Date</label>
                            <input type="date" class="form-control" name="expired_date" id="editMasterExpiredDate" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="editMasterNoLot">No. Lot</label>
                            <input type="text" class="form-control" name="no_lot" id="editMasterNoLot" maxlength="100" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="editMasterQtyBox">Qty Box</label>
                            <input type="number" class="form-control" name="qty_box" id="editMasterQtyBox" min="0" step="1" value="0" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="editMasterQtyPcs">Qty Pcs</label>
                            <input type="number" class="form-control" name="qty_pcs" id="editMasterQtyPcs" min="0" step="1" value="0" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="editMasterQty">Qty Total</label>
                            <input type="number" class="form-control" name="qty" id="editMasterQty" min="0" step="1" value="0" required>
                        </div>
                    </div>
                    <small class="text-muted">Perubahan Qty Box atau Qty Pcs akan menghitung ulang Qty Total otomatis apabila dimensi tersedia.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning font-weight-bold text-dark" id="btnSimpanEditMaster"><i class="fas fa-save"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <footer class="main-footer">
        <strong>Copyright &copy; 2022 <a href="https://kiu.co.id">PT.KARISMA INDOARGO UNIVERSAL</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block">
            <b>Version</b> 1.0
        </div>
    </footer>
</div>

<?php if ($canViewMasterOpname) : ?>
<script>
window.addEventListener('load', function () {
    var masterActionToken = '<?= html_escape($master_action_token ?? '') ?>';
    var uploadSource = 'opname_master';
    var isUploadBusy = false;

    function openUploadMasterModal(source) {
        uploadSource = source === 'opname_it' ? 'opname_it' : 'opname_master';
        var isIt = uploadSource === 'opname_it';
        $('#uploadMasterSource').val(uploadSource);
        $('#modalUploadMasterHeader')
            .toggleClass('bg-primary', !isIt)
            .toggleClass('bg-info', isIt);
        $('#modalUploadMasterTitle').html(
            '<i class="fas ' + (isIt ? 'fa-server' : 'fa-file-upload') + ' mr-2"></i>' +
            (isIt ? 'Upload Master Opname IT (Khusus Superadmin)' : 'Upload Master Opname')
        );
        $('#uploadSourceBadge').text('Sumber: ' + uploadSource);
        $('#formUploadMasterOpname')[0].reset();
        $('#masterUploadFileLabel').text('Pilih file .csv (maks. 5 MB)...');
        $('#masterUploadFileMeta').text('Belum ada file yang dipilih.');
        $('#modalUploadProgressWrap').addClass('d-none');
        $('#modalUploadMasterResult').addClass('d-none').removeClass('alert alert-success alert-danger').empty();
        $('#modalUploadMasterOpname').modal('show');
    }

    $('.master-upload').on('click', function () {
        openUploadMasterModal($(this).data('source'));
    });

    $('#masterUploadFile').on('change', function () {
        if (!this.files || !this.files.length) {
            $('#masterUploadFileLabel').text('Pilih file .csv (maks. 5 MB)...');
            $('#masterUploadFileMeta').text('Belum ada file yang dipilih.');
            return;
        }
        var file = this.files[0];
        var sizeKb = (file.size / 1024).toFixed(1);
        $('#masterUploadFileLabel').text(file.name);
        $('#masterUploadFileMeta').text('File terpilih: ' + file.name + ' (' + sizeKb + ' KB)');
    });

    $('#formUploadMasterOpname').on('submit', function (e) {
        e.preventDefault();
        if (isUploadBusy) { return; }
        var fileInput = $('#masterUploadFile')[0];
        if (!fileInput || !fileInput.files || !fileInput.files.length) {
            toast('warning', 'Pilih berkas CSV terlebih dahulu.');
            return;
        }
        var label = uploadSource === 'opname_it' ? 'Opname IT' : 'Opname Master';
        var form = new FormData();
        form.append('file', fileInput.files[0]);
        form.append('input_source', uploadSource);
        form.append('action_token', masterActionToken);

        isUploadBusy = true;
        $('#btnSubmitUploadMaster').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengimpor...');
        $('#modalUploadProgressWrap').removeClass('d-none');
        $('#modalUploadMasterResult').addClass('d-none').removeClass('alert alert-success alert-danger').empty();
        $('#masterImportResult').text('Mengimpor ' + label + '...').removeClass('text-danger text-success');

        $.ajax({
            url: '<?= base_url('admin/stockopname/master_opname/import') ?>',
            type: 'POST',
            data: form,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (res) {
            var errors = (res.data && res.data.errors) || [];
            var detailText = res.message + (errors.length ? '\n' + errors.join('\n') : '');
            $('#modalUploadMasterResult')
                .removeClass('d-none alert-success alert-danger')
                .addClass('alert ' + (res.status ? 'alert-success' : 'alert-danger'))
                .text(detailText);
            $('#masterImportResult')
                .text(detailText)
                .css('white-space', 'pre-line')
                .toggleClass('text-danger', !res.status)
                .toggleClass('text-success', !!res.status);
            if (res.status) {
                if (table) { table.ajax.reload(null, false); }
                loadSummary(false);
                toast('success', res.message || 'Impor CSV berhasil.');
            } else {
                toast('error', res.message || 'Impor CSV gagal.');
            }
        }).fail(function (xhr) {
            var msg = ajaxMessage(xhr, label + ': server gagal memproses berkas.');
            $('#modalUploadMasterResult')
                .removeClass('d-none alert-success')
                .addClass('alert alert-danger')
                .text(msg);
            $('#masterImportResult').text(msg).addClass('text-danger');
            toast('error', msg);
        }).always(function () {
            isUploadBusy = false;
            $('#modalUploadProgressWrap').addClass('d-none');
            $('#btnSubmitUploadMaster').prop('disabled', false).html('<i class="fas fa-upload"></i> Proses Upload CSV');
        });
    });
    $('.master-delete').on('click', function () {
        var button = $(this), scope = button.data('scope'), label = button.text().trim();
        $.post('<?= base_url('admin/stockopname/master_opname/delete-count') ?>', {scope: scope, action_token: masterActionToken}, function (res) {
            if (!res.status) { window.alert(res.message); return; }
            var count = Number(res.data.count || 0);
            if (!window.confirm(label + ': hapus ' + count + ' baris dari ' + (scope === 'all' ? 'seluruh tabel stockopname_master_item' : "input_source = '" + scope + "'") + '?')) { return; }
            button.prop('disabled', true);
            $.post('<?= base_url('admin/stockopname/master_opname/delete') ?>', {scope: scope, action_token: masterActionToken}, function (result) {
                window.alert(result.message); if (result.status) { table.ajax.reload(null, false); loadSummary(false); }
            }, 'json').always(function () { button.prop('disabled', false); });
        }, 'json');
    });

    $('#btnSyncMasterBarang').on('click', function () {
        var $btn = $(this);
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyinkronkan...');
        $.post('<?= base_url('admin/stockopname/master_opname/sync-master-barang') ?>', {action_token: masterActionToken}, function (res) {
            $('#masterImportResult')
                .text(res.message || '')
                .toggleClass('text-danger', !res.status)
                .toggleClass('text-success', !!res.status);
            if (res.status) {
                refreshCatalogNext = true;
                if (table) { table.ajax.reload(null, false); }
                loadSummary(false);
                if (typeof window.refreshStockopnameZahirCatalog === 'function') {
                    window.refreshStockopnameZahirCatalog(false);
                }
                toast('success', res.message || 'Sinkronisasi berhasil.');
            } else {
                toast('error', res.message || 'Sinkronisasi gagal.');
            }
        }, 'json').fail(function (xhr) {
            var msg = ajaxMessage(xhr, 'Gagal menyinkronkan data dengan Master Barang.');
            $('#masterImportResult').text(msg).addClass('text-danger');
            toast('error', msg);
        }).always(function () {
            $btn.prop('disabled', false).html(origHtml);
        });
    });

    $('.js-export-master-opname').on('click', function () {
        var baseUrl = '<?= base_url($routeBase . '/export-excel') ?>';
        var params = [];
        var statusVal = $('#mbStatusFilter').length ? $.trim($('#mbStatusFilter').val()) : '';
        var searchVal = $('#mbSearch').length ? $.trim($('#mbSearch').val()) : '';
        if (statusVal !== '') {
            params.push('qrcode_status=' + encodeURIComponent(statusVal));
        }
        if (searchVal !== '') {
            params.push('search=' + encodeURIComponent(searchVal));
        }
        window.location.href = baseUrl + (params.length ? '?' + params.join('&') : '');
    });

    var selectedId = null;
    var selectedPrintIds = {};
    $('#btnGenerateQrBatch').closest('.mb-panel').hide();
    $('#btnGenerateQrBatch,#btnRetryFailedQr,#btnResetQrOpname').hide();
    var qrcodeStatus = '';
    var refreshCatalogNext = false;
    var refreshMasterBusy = false;
    var isQrRunning = false;
    var qrRun = {processed: 0, success: 0, failed: 0, total: 0, mode: 'normal'};
    var qrButtonHtml = {
        normal: $('#btnGenerateQrBatch').html(),
        retry: $('#btnRetryFailedQr').html(),
        reset: $('#btnResetQrOpname').length ? $('#btnResetQrOpname').html() : ''
    };
    $('[data-toggle="tooltip"]').tooltip();
    var table;
    function initMasterOpnameTable() {
        if (table) { return; }
        table = $('#tableMasterBarang').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        searchDelay: 350,
        order: [[0, 'asc']],
        ajax: {
            url: '<?= base_url($routeBase . '/ajax-list') ?>',
            type: 'POST',
            data: function (d) {
                // Sinkronkan nilai pencarian DataTables framework dan input kustom #mbSearch
                var dtSearch = (d.search && typeof d.search.value === 'string') ? d.search.value.trim() : '';
                var customSearch = $('#mbSearch').length ? $('#mbSearch').val().trim() : '';
                var finalSearch = dtSearch !== '' ? dtSearch : customSearch;
                d.search = {value: finalSearch};
                d.qrcode_status = $('#mbStatusFilter').val();
                d.refresh_catalog = refreshCatalogNext ? '1' : '0';
                refreshCatalogNext = false;
            },
            dataSrc: function (response) {
                var notice = response.catalog_error || ((response.catalog_stale || response.catalog_cached) ? 'Sumber Zahir belum diverifikasi pada request ini. Status QR dari cache tidak dipakai sebagai verifikasi terbaru; klik Refresh.' : '');
                $('#masterSyncNotice').text(notice).toggleClass('d-none', !notice);
                return response.data || [];
            }
        },
        columns: [
            {data: 'nama_barang', render: function (value, type) { return type === 'display' ? escapeHtml(value) : value; }},
            {data: 'expired_date', render: function (value) { return formatExpiredDate(value); }},
            {data: 'qty', render: function (value) { return formatNumber(value); }},
            {data: 'qty_pcs', render: function (value) { return formatNumber(value); }},
            {data: 'qty_box', render: function (value) { return formatNumber(value); }},
            {data: 'pending_qty', orderable: false, render: formatNumber},
            {data: 'pending_qty_box', orderable: false, render: formatNumber},
            {data: 'pending_qty_pcs', orderable: false, render: formatNumber},
            {data: 'sync_status', orderable: false, searchable: false, render: function (value, type, row) {
                return type === 'display' ? renderSyncStatus(value, row.sync_reason) : value;
            }},
            {data: null, orderable: false, searchable: false, className: 'text-center', render: function (value, type, row) {
                if (type !== 'display') { return ''; }
                var deleteButton = ' <button type="button" class="btn btn-danger btn-sm btn-delete-master-opname" data-id="' + escapeHtml(row.id) + '" title="Hapus Data Master Opname"><i class="fas fa-trash-alt"></i> Hapus</button>';
                if (row.sync_status === 'manual_ready') {
                    return '<a class="btn btn-info btn-sm" target="_blank" rel="noopener" href="<?= base_url('admin/stockopname/master_opname/print-qrcode/') ?>' + encodeURIComponent(row.id) + '" title="Cetak QR manual"><i class="fas fa-qrcode"></i> Cetak</a> ' +
                        '<button type="button" class="btn btn-warning btn-sm btn-edit-master-opname" data-id="' + escapeHtml(row.id) + '" title="Edit master"><i class="fas fa-pencil-alt"></i></button>' + deleteButton;
                }
                return '<button type="button" class="btn btn-warning btn-sm mb-icon-btn btn-edit-master-opname" data-id="' + escapeHtml(row.id) + '" title="Edit Data Master Opname" data-toggle="tooltip"><i class="fas fa-pencil-alt"></i></button>' + deleteButton;
            }}
        ],
        rowCallback: function (row, data) {
            $(row).toggleClass('master-row-selected', !!selectedId && String(data.id) === String(selectedId));
        },
        drawCallback: function () {
            var rows = this.api().rows({page: 'current'}).data();
            if (!selectedId && rows.length > 0) {
                selectedId = rows[0].id;
            } else if (!selectedId && rows.length === 0) {
            } else {
            }
            syncPrintSelectionUi();
            $('[data-toggle="tooltip"]').tooltip();
        }
    });
    }

    function selectedPrintIdList() {
        return Object.keys(selectedPrintIds).filter(function (id) {
            return selectedPrintIds[id];
        }).map(function (id) {
            return parseInt(id, 10);
        }).filter(function (id) {
            return id > 0;
        });
    }

    function syncPrintSelectionUi() {
        var total = selectedPrintIdList().length;
        $('.mb-selected-count').text(formatNumber(total));
        $('#btnPrintSelected').prop('disabled', total === 0);
        $('#tableMasterBarang .print-item-check').each(function () {
            this.checked = !!selectedPrintIds[String($(this).data('id'))];
        });
    }

    function formatNumber(value) {
        var parsed = Number(value || 0);
        return parsed.toLocaleString('id-ID');
    }

    function parseDisplayNumber(value) {
        return parseInt(String(value || '0').replace(/[^\d]/g, ''), 10) || 0;
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function toast(icon, title) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: title,
                showConfirmButton: false,
                timer: 2400
            });
            return;
        }
        alert(title);
    }

    function ajaxMessage(xhr, fallback) {
        if (xhr.responseJSON && xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }
        if (xhr.responseText) {
            try {
                var parsed = JSON.parse(xhr.responseText);
                if (parsed.message) {
                    return parsed.message;
                }
            } catch (e) {}
        }
        return fallback;
    }

    function renderSyncStatus(status, reason) {
        var labels = {
            manual_ready: ['QR manual siap', 'ready'],
            manual_invalid: ['QR manual perlu diperbarui', 'pending'],
            generated: ['QR siap', 'ready'],
            not_generated: ['QR belum dibuat', 'pending'],
            file_missing: ['File QR hilang', 'pending'],
            not_in_local: ['Barang lokal tidak ditemukan', 'pending'],
            name_mismatch: ['Nama barang berbeda', 'pending'],
            not_in_zahir: ['Kode tidak ada di LOT Zahir', 'pending'],
            pair_missing: ['Barang dan expired date tidak tersedia', 'pending'],
            unverified: ['Sumber Zahir belum terverifikasi', 'pending']
        };
        var item = labels[status] || labels.unverified;
        return '<span class="mb-badge ' + item[1] + '">' + item[0] + '</span>' +
            '<div class="mb-asset-path mt-1">' + escapeHtml(reason || '') + '</div>';
    }

    function displayValue(value) {
        var text = String(value === null || value === undefined ? '' : value).trim();
        return text === '' ? '-' : text;
    }

    function formatExpiredDate(value) {
        value = displayValue(value);
        if (value === '-') { return value; }

        var match = value.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T].*)?$/);
        return match ? match[3] + '/' + match[2] + '/' + match[1] : value;
    }
    function loadSummary(showToast) {
        $.getJSON('<?= base_url($qrcodeRouteBase . '/summary') ?>', function (res) {
            if (!res.success) {
                toast('error', res.message || 'Gagal memuat summary');
                return;
            }
            $('#qrTotalItem').text(formatNumber(res.total || 0));
            $('#qrDoneItem').text(formatNumber(res.done || 0));
            $('#qrPendingItem').text(formatNumber(res.pending || 0));
            $('#qrFailedItem').text(formatNumber(res.failed || 0));
            var qtyZeroTotal = res.qty_zero_total !== undefined ? res.qty_zero_total : <?= $qtyZeroCount ?>;
            $('#mainQtyZeroTotal').text(formatNumber(qtyZeroTotal));
            $('#btnRetryFailedQr').prop('disabled', isQrRunning || parseInt(res.failed || 0, 10) <= 0);
            if (showToast) {
                toast('success', 'Status QR Code diperbarui');
            }
        }).fail(function () {
            toast('error', 'Server tidak merespons');
        });
    }
    function setQrButtons(disabled) {
        $('#btnGenerateQrBatch,#btnRetryFailedQr,#btnResetQrOpname,#btnRefreshQrStatus,#btnRefreshMasterBarang').prop('disabled', disabled);
        if (!disabled) {
            $('#btnGenerateQrBatch').html(qrButtonHtml.normal);
            $('#btnRetryFailedQr').html(qrButtonHtml.retry);
            if ($('#btnResetQrOpname').length) {
                $('#btnResetQrOpname').html(qrButtonHtml.reset);
            }
            loadSummary(false);
        }
    }

    function setQrRunningState(running, mode) {
        $('#qrProgressTrack,#qrProgressBar').toggleClass('is-running', running);
        $('#qrProgressStatus').toggleClass('is-running', running);
        if (running) {
            var $button = mode === 'retry' ? $('#btnRetryFailedQr') : $('#btnGenerateQrBatch');
            var label = mode === 'retry' ? 'Retry berjalan' : 'Generate berjalan';
            $button.html('<i class="fas fa-spinner fa-spin"></i> ' + label);
            return;
        }

        $('#btnGenerateQrBatch').html(qrButtonHtml.normal);
        $('#btnRetryFailedQr').html(qrButtonHtml.retry);
        if ($('#btnResetQrOpname').length) {
            $('#btnResetQrOpname').html(qrButtonHtml.reset);
        }
    }

    function setQrProgress(percent, processedText, statusText) {
        percent = Math.max(0, Math.min(100, parseInt(percent || 0, 10)));
        var displayPercent = isQrRunning && percent === 0 ? 4 : percent;
        $('#qrProgressBar')
            .css('width', displayPercent + '%')
            .attr('aria-valuenow', percent)
            .text(percent + '%');
        $('#qrProgressProcessed').text(processedText);
        $('#qrProgressSuccess').text('Sukses: ' + formatNumber(qrRun.success));
        $('#qrProgressFailed').text('Gagal: ' + formatNumber(qrRun.failed));
        $('#qrProgressStatus').html(isQrRunning ? '<span class="qr-pulse">Status: ' + escapeHtml(statusText) + '</span>' : 'Status: ' + escapeHtml(statusText));
    }

    function loadFailedList() {
        $.getJSON('<?= base_url($qrcodeRouteBase . '/failed_list') ?>', function (res) {
            if (!res.success || !res.data || !res.data.length) {
                $('#qrFailedListWrap').hide();
                $('#qrFailedListBody').empty();
                return;
            }

            var html = '';
            $.each(res.data, function (_, row) {
                html += '<tr>' +
                    '<td>' + escapeHtml(row.id) + '</td>' +
                    '<td>' + escapeHtml(row.kode_barang) + '</td>' +
                    '<td>' + escapeHtml(row.qrcode_error_message || '-') + '</td>' +
                    '<td>' + escapeHtml(row.qrcode_attempt_count || 0) + '</td>' +
                    '<td>' + escapeHtml(row.qrcode_updated_at || '-') + '</td>' +
                    '</tr>';
            });
            $('#qrFailedListBody').html(html);
            $('#qrFailedListWrap').show();
        });
    }

    function startQrRun(mode) {
        if (isQrRunning) {
            return;
        }

        mode = mode === 'retry' ? 'retry' : 'normal';
        var title = mode === 'retry' ? 'Retry data QR Code gagal?' : 'Generate QR Code opname?';
        var text = mode === 'retry'
            ? 'Sistem hanya memproses data FAILED dengan retry flag aktif.'
            : 'Sistem memproses data PENDING bertahap per batch 100 tanpa reload halaman.';

        function begin() {
            isQrRunning = true;
            qrRun = {
                processed: 0,
                success: 0,
                failed: 0,
                total: mode === 'retry' ? parseDisplayNumber($('#qrFailedItem').text()) : parseDisplayNumber($('#qrTotalItem').text()),
                mode: mode
            };
            setQrButtons(true);
            setQrRunningState(true, mode);
            var totalLabel = qrRun.total > 0 ? formatNumber(qrRun.total) : 'menghitung';
            setQrProgress(0, 'Processed: 0 / ' + totalLabel, mode === 'retry' ? 'mulai retry' : 'mulai generate');
            runQrBatch(mode);
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: text,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: mode === 'retry' ? 'Retry' : 'Generate',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) {
                    begin();
                }
            });
            return;
        }

        if (confirm(title)) {
            begin();
        }
    }

    function runQrBatch(mode) {
        var url = mode === 'retry'
            ? '<?= base_url($qrcodeRouteBase . '/retry_failed') ?>'
            : '<?= base_url($qrcodeRouteBase . '/generate_batch') ?>';

        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            timeout: 28000,
            data: {batch_size: 100},
            success: function (res) {
                if (!res.success) {
                    toast('error', res.message || 'Generate QR Code gagal');
                    isQrRunning = false;
                    setQrRunningState(false, mode);
                    setQrButtons(false);
                    return;
                }

                qrRun.processed += parseInt(res.processed || 0, 10);
                qrRun.success += parseInt(res.success_count || 0, 10);
                qrRun.failed += parseInt(res.failed_count || 0, 10);
                qrRun.total = mode === 'retry'
                    ? parseInt(res.total_failed || (qrRun.processed + (res.remaining_failed || 0)), 10)
                    : parseInt(res.total || 0, 10);

                var remaining = mode === 'retry' ? parseInt(res.remaining_failed || 0, 10) : parseInt(res.remaining || 0, 10);
                var processedLabel = 'Processed: ' + formatNumber(qrRun.processed) + ' / ' + formatNumber(qrRun.total || qrRun.processed);
                var statusLabel = res.is_completed ? 'selesai' : 'batch berjalan, sisa ' + formatNumber(remaining);
                setQrProgress(res.percent || 0, processedLabel, statusLabel);
                loadSummary(false);

                if (!res.is_completed && (parseInt(res.processed || 0, 10) > 0 || res.time_limited)) {
                    window.setTimeout(function () {
                        runQrBatch(mode);
                    }, 250);
                    return;
                }

                isQrRunning = false;
                setQrRunningState(false, mode);
                setQrButtons(false);
                setQrProgress(res.percent || 100, processedLabel, 'selesai');
                table.ajax.reload(null, false);
                if (selectedId) {
                }
                loadFailedList();
                toast('success', mode === 'retry' ? 'Retry QR Code selesai' : 'Generate QR Code selesai');
            },
            error: function (xhr) {
                isQrRunning = false;
                setQrRunningState(false, mode);
                setQrButtons(false);
                setQrProgress(0, 'Processed: ' + formatNumber(qrRun.processed) + ' / ' + formatNumber(qrRun.total), 'request gagal');
                loadSummary(false);
                loadFailedList();
                toast('error', ajaxMessage(xhr, 'Server gagal memproses batch QR Code'));
            }
        });
    }

    function resetQrOpnameData() {
        if (isQrRunning) {
            return;
        }

        function begin() {
            isQrRunning = true;
            setQrButtons(true);
            $('#btnResetQrOpname').html('<i class="fas fa-spinner fa-spin"></i> Reset berjalan');
            setQrProgress(0, 'Processed: 0 / 0', 'reset data');

            $.ajax({
                url: '<?= base_url('admin/stockopname/qrcode/reset') ?>',
                type: 'POST',
                dataType: 'json',
                timeout: 30000,
                data: {confirm_reset: 1},
                success: function (res) {
                    if (!res.status) {
                        toast('error', res.message || 'Reset QR Code gagal');
                        return;
                    }

                    var data = res.data || {};
                    selectedId = null;
                    qrcodeStatus = '';
                    $('.filter-card').removeClass('active');
                    $('#qrFailedListWrap').hide();
                    $('#qrFailedListBody').empty();
                    qrRun = {processed: data.master_rows_reset || 0, success: 0, failed: 0, total: data.master_rows_reset || 0, mode: 'reset'};
                    setQrProgress(100, 'Processed: ' + formatNumber(qrRun.processed) + ' / ' + formatNumber(qrRun.total), 'reset selesai');
                    table.ajax.reload(null, false);
                    loadSummary(false);
                    toast('success', res.message || 'Reset QR Code selesai');
                },
                error: function (xhr) {
                    toast('error', ajaxMessage(xhr, 'Server gagal reset QR Code opname'));
                },
                complete: function () {
                    isQrRunning = false;
                    setQrRunningState(false, 'normal');
                    setQrButtons(false);
                }
            });
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Reset QR Code opname?',
                text: 'Gambar QR akan dihapus, data input opname dikosongkan, index input direset, dan status QR master kembali PENDING.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Reset',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) {
                    begin();
                }
            });
            return;
        }

        if (confirm('Reset QR Code opname?')) {
            begin();
        }
    }

    var searchDebounceTimer = null;
    $('#mbSearch').on('input keyup search change', function () {
        clearTimeout(searchDebounceTimer);
        var val = this.value;
        searchDebounceTimer = setTimeout(function () {
            selectedId = null;
            var $dtInput = $('#tableMasterBarang_filter input');
            if ($dtInput.length && $dtInput.val() !== val) {
                $dtInput.val(val);
            }
            table.search(val).draw();
        }, 300);
    });

    $(document).on('input keyup search change', '#tableMasterBarang_filter input', function () {
        var val = this.value;
        if ($('#mbSearch').val() !== val) {
            $('#mbSearch').val(val);
        }
    });

    $('#mbStatusFilter').on('change', function () {
        selectedId = null;
        table.ajax.reload();
    });

    $('#checkPositiveQtyPcs').on('change', function () {
        var $checkbox = $(this);
        if (!$checkbox.is(':checked')) {
            selectedPrintIds = {};
            syncPrintSelectionUi();
            table.rows({page: 'current'}).invalidate('data').draw(false);
            return;
        }

        $checkbox.prop('disabled', true);
        $.getJSON('<?= base_url($routeBase . '/positive-qty-pcs-ids') ?>')
            .done(function (res) {
                if (!res.status || !res.data || !Array.isArray(res.data.ids)) {
                    $checkbox.prop('checked', false);
                    toast('error', res.message || 'Gagal memilih barang Qty Pcs lebih dari 0');
                    return;
                }

                selectedPrintIds = {};
                res.data.ids.forEach(function (id) {
                    selectedPrintIds[String(id)] = true;
                });
                syncPrintSelectionUi();
                table.rows({page: 'current'}).invalidate('data').draw(false);
                toast('success', res.message || 'Barang Qty Pcs lebih dari 0 berhasil dipilih');
            })
            .fail(function (xhr) {
                $checkbox.prop('checked', false);
                toast('error', ajaxMessage(xhr, 'Server gagal mengambil pilihan Qty Pcs'));
            })
            .always(function () {
                $checkbox.prop('disabled', false);
            });
    });

    $('#tableMasterBarang').on('change', '.print-item-check', function () {
        var id = String($(this).data('id'));
        if (this.checked) {
            selectedPrintIds[id] = true;
        } else {
            delete selectedPrintIds[id];
            $('#checkPositiveQtyPcs').prop('checked', false);
        }
        syncPrintSelectionUi();
    });

    $('#btnPrintSelected').on('click', function () {
        var ids = selectedPrintIdList();
        if (!ids.length) {
            toast('warning', 'Pilih minimal satu barang untuk print');
            return;
        }

        var form = $('<form>', {
            method: 'POST',
            action: '<?= base_url($routeBase . '/print-sebagian') ?>',
            target: '_blank'
        }).append($('<input>', {
            type: 'hidden',
            name: 'selected_ids',
            value: JSON.stringify(ids)
        }));
        $('body').append(form);
        form.trigger('submit');
        form.remove();
    });

    $('.filter-card').on('click', function () {
        var status = $(this).data('qrcode-status') || '';
        if (!status) { return; }
        qrcodeStatus = $('#mbStatusFilter').val() === status ? '' : status;
        $('#mbStatusFilter').val(qrcodeStatus);
        $('.filter-card').removeClass('active');
        if (qrcodeStatus) {
            $(this).addClass('active');
        }
        selectedId = null;
        table.ajax.reload();
    });

    $('#btnRefreshMasterBarang').on('click', function () {
        if (refreshMasterBusy) { return; }
        refreshMasterBusy = true;
        $('#btnRefreshMasterBarang').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Memperbarui...');
        refreshCatalogNext = true;
        $('#masterSyncNotice').removeClass('d-none').text('Memperbarui data Master Opname dan memeriksa Zahir...');
        table.ajax.reload(null, false);
        loadSummary(true);
        loadFailedList();
    });
    $('#tableMasterBarang').on('xhr.dt', function () {
        if (refreshMasterBusy) {
            refreshMasterBusy = false;
            $('#btnRefreshMasterBarang').prop('disabled', false).html('<i class="fas fa-sync-alt"></i> Refresh');
            if (typeof window.refreshStockopnameZahirCatalog === 'function') {
                window.refreshStockopnameZahirCatalog(false);
            }
        }
    });

    $('#btnGenerateQrBatch').on('click', function () {
        startQrRun('normal');
    });

    $('#btnRetryFailedQr').on('click', function () {
        startQrRun('retry');
    });

    $('#btnResetQrOpname').on('click', function () {
        resetQrOpnameData();
    });

    $('#btnRefreshQrStatus').on('click', function () {
        loadSummary(true);
        loadFailedList();
    });

    $('#btnPrintStockCardRange').on('click', function () {
        window.open('<?= base_url('admin/stockopname/master_opname/print-kartu-stock-3075-3267') ?>', '_blank', 'noopener');
    });

    $('#tableMasterBarang').on('click', '.btn-generate-asset', function () {
        var $button = $(this);
        var id = $button.data('id');
        var regenerate = $button.data('regenerate') || 0;
        var original = $button.html();
        var url = '<?= base_url($routeBase . '/generate-qrcode') ?>';

        $('[data-toggle="tooltip"]').tooltip('hide');
        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: {id: id, regenerate: regenerate},
            success: function (res) {
                if (!res.status) {
                    toast('error', res.message || 'Generate gagal');
                    return;
                }
                selectedId = id;
                table.ajax.reload(null, false);
                loadSummary(false);
                toast('success', res.message || 'Asset berhasil dibuat');
            },
            error: function (xhr) {
                toast('error', ajaxMessage(xhr, 'Server gagal generate asset'));
            },
            complete: function () {
                $button.prop('disabled', false).html(original);
            }
        });
    });

    var masterSearchTimer = null;
    var masterSearchRequest = null;
    var masterSearchItems = {};
    var masterSelectedDimension = 0;

    function updateMasterQtyBuku() {
        var pcs = Math.max(0, parseInt($('#masterQtyPcs').val(), 10) || 0);
        var box = Math.max(0, parseInt($('#masterQtyBox').val(), 10) || 0);
        $('#masterQtyBuku').val(box * masterSelectedDimension + pcs);
    }

    $('#masterQtyPcs,#masterQtyBox').on('input', updateMasterQtyBuku);

    function resetMasterSourceSelection() {
        masterSelectedDimension = 0;
        updateMasterQtyBuku();
        $('#masterSourceId,#masterKodeBarang,#masterNamaBarang,#masterDimensi').val('');
        $('#masterSourceSelected').removeClass('alert-success').addClass('alert-light')
            .text('Pilih barang dari hasil pencarian untuk mengisi data dan dimensi.');
    }

    function hideMasterSearchResults() {
        $('#masterSourceResult').empty().hide();
    }

    function showMasterSearchResults(items) {
        masterSearchItems = {};
        if (!items || !items.length) {
            $('#masterSourceResult').html('<div class="list-group-item text-muted">Barang tidak ditemukan.</div>').show();
            return;
        }
        var html = '';
        items.forEach(function (item) {
            masterSearchItems[String(item.id)] = item;
            html += '<button type="button" class="list-group-item list-group-item-action btn-select-master-source" data-id="' + escapeHtml(item.id) + '">' +
                '<strong>' + escapeHtml(item.nama_barang) + '</strong><br><small>' + escapeHtml(item.kd_barang || item.kode_barang_system || '-') + ' &middot; P×L×T: ' + escapeHtml(item.p) + '×' + escapeHtml(item.l) + '×' + escapeHtml(item.t) + '</small></button>';
        });
        $('#masterSourceResult').html(html).show();
    }

    $('#masterSourceSearch').on('input', function () {
        var keyword = $.trim($(this).val());
        resetMasterSourceSelection();
        window.clearTimeout(masterSearchTimer);
        if (masterSearchRequest) {
            masterSearchRequest.abort();
        }
        if (keyword.length < 2) {
            hideMasterSearchResults();
            return;
        }
        masterSearchTimer = window.setTimeout(function () {
            masterSearchRequest = $.ajax({
                url: '<?= base_url($routeBase . '/item-search') ?>',
                type: 'GET',
                dataType: 'json',
                data: {keyword: keyword},
                success: function (res) {
                    if (!res.status) {
                        hideMasterSearchResults();
                        toast('error', res.message || 'Gagal mencari barang');
                        return;
                    }
                    showMasterSearchResults(res.data || []);
                },
                error: function (xhr, status) {
                    if (status !== 'abort') {
                        toast('error', ajaxMessage(xhr, 'Server gagal mencari barang'));
                    }
                },
                complete: function () { masterSearchRequest = null; }
            });
        }, 300);
    });

    $('#masterSourceResult').on('click', '.btn-select-master-source', function () {
        var item = masterSearchItems[String($(this).data('id'))];
        if (!item) { return; }
        var dimension = (parseInt(item.p || 0, 10) * parseInt(item.l || 0, 10) * parseInt(item.t || 0, 10));
        masterSelectedDimension = dimension;
        updateMasterQtyBuku();
        $('#masterSourceId').val(item.id);
        $('#masterKodeBarang').val(item.kd_barang || item.kode_barang_system || '');
        $('#masterNamaBarang').val(item.nama_barang || '');
        $('#masterDimensi').val((item.p || 0) + ' × ' + (item.l || 0) + ' × ' + (item.t || 0) + ' = ' + dimension);
        $('#masterSourceSelected').removeClass('alert-light').addClass('alert-success')
            .text('Barang dipilih. Dimensi akan dihitung ulang oleh server saat disimpan.');
        hideMasterSearchResults();
    });

    $('#formTambahMaster').on('submit', function (e) {
        e.preventDefault();
        if (!$('#masterSourceId').val()) {
            toast('warning', 'Pilih barang dari hasil pencarian terlebih dahulu');
            return;
        }
        var $button = $('#btnSimpanMaster');
        if ($button.prop('disabled')) { return; }
        var original = $button.html();
        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan');
        $.ajax({
            url: '<?= base_url($routeBase . '/create') ?>',
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize(),
            success: function (res) {
                if (!res.status) {
                    toast('error', res.message || 'Gagal menyimpan master opname');
                    return;
                }
                $('#modalTambahMaster').modal('hide');
                $('#btnRefreshMasterBarang').trigger('click');
                toast('success', res.message || 'Master opname berhasil ditambahkan');
            },
            error: function (xhr) { toast('error', ajaxMessage(xhr, 'Server gagal menyimpan master opname')); },
            complete: function () { $button.prop('disabled', false).html(original); }
        });
    });

    $('#modalTambahMaster').on('hidden.bs.modal', function () {
        window.clearTimeout(masterSearchTimer);
        if (masterSearchRequest) { masterSearchRequest.abort(); }
        masterSearchItems = {};
        $('#formTambahMaster')[0].reset();
        hideMasterSearchResults();
        resetMasterSourceSelection();
    });

    $('#modalTambahMaster').on('shown.bs.modal', function () {
        $('#masterSourceSearch').trigger('focus');
    });

    $('#tableMasterBarang').on('click', '.btn-delete-master-opname', function (event) {
        event.stopPropagation();
        var $button = $(this);
        if ($button.prop('disabled')) { return; }
        var id = $button.data('id');
        var row = table.rows().data().toArray().find(function (item) { return String(item.id) === String(id); });
        if (!row) { return; }
        if (!window.confirm('Hapus master opname "' + row.nama_barang + '" (kode: ' + row.kode_barang + ', expired: ' + row.expired_date + ', lot: ' + (row.no_lot || '-') + ')? Data yang sudah digunakan pada opname, request, pending, atau snapshot tidak dapat dihapus.')) { return; }
        $button.prop('disabled', true);
        $.ajax({
            url: '<?= base_url('admin/stockopname/master_opname/delete-item') ?>',
            type: 'POST',
            dataType: 'json',
            data: {id: id, action_token: masterActionToken},
            success: function (res) {
                if (!res.status) { toast('error', res.message || 'Gagal menghapus master opname'); return; }
                delete selectedPrintIds[String(id)];
                if (String(selectedId) === String(id)) { selectedId = null; }
                table.ajax.reload(null, false);
                loadSummary(false);
                toast('success', res.message || 'Master opname berhasil dihapus');
            },
            error: function (xhr) { toast('error', ajaxMessage(xhr, 'Server gagal menghapus master opname')); },
            complete: function () { $button.prop('disabled', false); }
        });
    });

    $('#tableMasterBarang').on('click', '.btn-edit-master-opname', function () {
        var rowData = table.row($(this).closest('tr')).data();
        if (!rowData) {
            toast('error', 'Data baris tidak ditemukan');
            return;
        }
        $('[data-toggle="tooltip"]').tooltip('hide');
        var dimensi = parseInt(rowData.dimensi || 0, 10) || 0;
        var expVal = String(rowData.expired_date || '').trim();
        var expMatch = expVal.match(/^(\d{4}-\d{2}-\d{2})/);
        var formattedDate = expMatch ? expMatch[1] : expVal;

        $('#editMasterOpnameAlert').addClass('d-none').empty();
        $('#editMasterId').val(rowData.id || '');
        $('#editMasterKodeBarang').val(rowData.kode_barang || '');
        $('#editMasterNamaBarang').val(rowData.nama_barang || '');
        $('#editMasterExpiredDate').val(formattedDate);
        $('#editMasterNoLot').val(rowData.no_lot || '-');
        $('#editMasterDimensiVal').val(dimensi);
        $('#editMasterDimensiDisplay').val(dimensi > 0 ? formatNumber(dimensi) : '0');
        $('#editMasterQty').val(parseInt(rowData.qty || 0, 10) || 0);
        $('#editMasterQtyBox').val(parseInt(rowData.qty_box || 0, 10) || 0);
        $('#editMasterQtyPcs').val(parseInt(rowData.qty_pcs || 0, 10) || 0);

        $('#modalEditMasterOpname').modal('show');
    });

    $('#editMasterQtyBox, #editMasterQtyPcs').on('input', function () {
        var dimensi = parseInt($('#editMasterDimensiVal').val() || 0, 10) || 0;
        var qtyBox = Math.max(0, parseInt($('#editMasterQtyBox').val() || 0, 10) || 0);
        var qtyPcs = Math.max(0, parseInt($('#editMasterQtyPcs').val() || 0, 10) || 0);
        if (dimensi > 0) {
            $('#editMasterQty').val((qtyBox * dimensi) + qtyPcs);
        }
    });

    $('#formEditMasterOpname').on('submit', function (e) {
        e.preventDefault();
        var $button = $('#btnSimpanEditMaster');
        var original = $button.html();
        $('#editMasterOpnameAlert').addClass('d-none').empty();
        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

        $.ajax({
            url: '<?= base_url('admin/stockopname/master_opname/update') ?>',
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize(),
            success: function (res) {
                if (!res.status) {
                    $('#editMasterOpnameAlert').removeClass('d-none').text(res.message || 'Gagal memperbarui data master opname.');
                    return;
                }
                $('#modalEditMasterOpname').modal('hide');
                selectedId = $('#editMasterId').val();
                table.ajax.reload(null, false);
                loadSummary(false);
                toast('success', res.message || 'Data master opname berhasil diperbarui');
            },
            error: function (xhr) {
                var msg = ajaxMessage(xhr, 'Server gagal memperbarui data master opname');
                $('#editMasterOpnameAlert').removeClass('d-none').text(msg);
            },
            complete: function () {
                $button.prop('disabled', false).html(original);
            }
        });
    });

    loadSummary(false);
    loadFailedList();
    if (window.location.hash !== '#data-master-barang') {
        initMasterOpnameTable();
    } else {
        $('#tab-master-opname').one('shown.bs.tab', function () {
            initMasterOpnameTable();
        });
    }
    $('#masterDataTabs a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        if (e.target && e.target.id === 'tab-master-opname') {
            initMasterOpnameTable();
        }
        $.fn.dataTable.tables({visible: true, api: true}).columns.adjust();
    });
    window.addEventListener('hashchange', function () {
        if (window.location.hash === '#data-master-barang') { $('#tab-master-barang').tab('show'); }
        if (window.location.hash === '#data-master-opname') { $('#tab-master-opname').tab('show'); }
    });
    if (window.location.hash === '#data-master-barang') { $('#tab-master-barang').tab('show'); }
});
</script>
<?php endif; ?>

<?php if (!empty($can_use_manual_qr)) { $this->load->view('content/admin/stockopname_manual_qr_form'); } ?>
