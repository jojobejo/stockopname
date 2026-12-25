<body class="hold-transition sidebar-mini">
<div class="wrapper">
<?php $this->load->view('partial/main/navbar.php'); ?>
<?php $this->load->view('partial/main/sidebar.php'); ?>
<link rel="stylesheet" href="<?= base_url('assets/css/wilayah-admin.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/wilayah-admin.css') ?>">
<main class="content-wrapper wa-page"><div class="wa-shell">
<header class="wa-hero"><div><span class="wa-eyebrow">PUSAT PENGATURAN · SUPERADMIN</span><h1>Konfigurasi Wilayah</h1><p>Atur lokasi, siapkan checker, dan susun cakupan supervisi dalam satu tempat.</p></div><a href="#tambah-checker" class="btn wa-add"><i class="fas fa-user-plus mr-2" aria-hidden="true"></i>Tambah checker</a></header>
        <?php foreach (['wilayah_error' => 'danger', 'wilayah_success' => 'success'] as $key => $type): ?>
            <?php if ($message = $this->session->flashdata($key)): ?>
                <div class="alert alert-<?= $type ?>" role="alert"><?= html_escape($message) ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
<div class="wa-stats">
<div><i class="fas fa-map-marker-alt" aria-hidden="true"></i><div><strong><?= count($wilayah) ?></strong><span>Lokasi terdaftar</span></div></div>
<div><i class="fas fa-users" aria-hidden="true"></i><div><strong><?= count($checkers) ?></strong><span>Akun checker</span></div></div>
<div><i class="fas fa-user-shield" aria-hidden="true"></i><div><strong><?= count($supervisors) ?></strong><span>Akun supervisor</span></div></div>
</div>
<nav class="wa-tabs" aria-label="Bagian konfigurasi">
<a href="#lokasi" data-wa-tab="lokasi"><i class="fas fa-map-marked-alt" aria-hidden="true"></i> Lokasi <span><?= count($wilayah) ?></span></a>
<a href="#penugasan-checker" data-wa-tab="penugasan-checker"><i class="fas fa-users" aria-hidden="true"></i> Checker <span><?= count($checkers) ?></span></a>
<a href="#cakupan-supervisor" data-wa-tab="cakupan-supervisor"><i class="fas fa-user-shield" aria-hidden="true"></i> Supervisor <span><?= count($supervisors) ?></span></a>
</nav>
<section id="lokasi" data-wa-panel>
        <div class="card"><div class="card-header"><h2 class="card-title" id="wilayah-form-title">Tambah wilayah</h2></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('master/wilayah/save') ?>" id="wilayah-form">
                    <input type="hidden" name="action_token" value="<?= html_escape($action_token) ?>">
                    <?php if ($this->config->item('csrf_protection')): ?>
                        <input type="hidden" name="<?= html_escape($this->security->get_csrf_token_name()) ?>" value="<?= html_escape($this->security->get_csrf_hash()) ?>">
                    <?php endif; ?>
                    <input type="hidden" name="id" id="wilayah-id" value="">
                    <div class="form-group"><label for="wilayah-nama">Nama lokasi</label>
                        <input class="form-control" name="nama_wilayah" id="wilayah-nama" maxlength="100" required placeholder="Contoh: Gudang A Eceran 1">
                    </div>
                    <button class="btn btn-primary" type="submit">Simpan wilayah</button>
                    <button class="btn btn-outline-secondary" type="button" id="wilayah-reset">Batal / Tambah baru</button>
                </form>
            </div>
        </div>
        <div class="card"><div class="card-header"><h2 class="card-title">Daftar lokasi dan checker</h2></div>
            <div class="card-body">
                <p>Penugasan dapat diubah pada <a href="#penugasan-checker">Pengaturan tim dan wilayah checker</a> di halaman ini. Perubahan berlaku setelah checker logout dan login ulang.</p>
                <div class="table-responsive"><table class="table table-striped table-bordered">
                    <thead><tr><th>ID</th><th>Nama lokasi</th><th>Tim 1 — Checker</th><th>Tim 2 — Checker</th><th>Aksi</th></tr></thead>
                    <tbody><?php foreach ($wilayah as $row): ?><tr>
                        <td><?= (int)$row['id'] ?></td><td><?= html_escape($row['nama_wilayah']) ?></td>
                        <?php foreach ([1, 2] as $tim): ?><td>
                            <?php if (!$row['tim_' . $tim]): ?>—<?php endif; ?>
                            <?php foreach ($row['tim_' . $tim] as $user): ?>
                                <div><?= html_escape($user['nm_karyawan']) ?> <small class="text-muted">(<?= html_escape($user['username']) ?>)</small></div>
                            <?php endforeach; ?>
                        </td><?php endforeach; ?>
                        <td><button type="button" class="btn btn-sm btn-outline-primary wilayah-edit" data-id="<?= (int)$row['id'] ?>" data-name="<?= html_escape($row['nama_wilayah']) ?>">Ubah</button></td>
                    </tr><?php endforeach; ?></tbody>
                </table></div>
            </div>
        </div>

</section><section id="penugasan-checker" data-wa-panel>
<?php $this->load->view('content/master/wilayah/create_checker.php'); ?>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Pengaturan tim dan wilayah checker</h2></div>
            <div class="card-body">
                <p>Pilih tim dan lokasi pada baris akun checker, lalu klik <strong>Simpan penugasan</strong>. Gunakan username untuk membedakan checker dengan nama yang sama.</p>
                <p class="text-muted">Setiap akun memiliki satu tim dan satu wilayah. Setelah diubah, checker harus logout dan login ulang sebelum melanjutkan input opname.</p>
                <div class="table-responsive"><table class="table table-striped table-bordered">
                    <thead><tr><th>Checker</th><th>Username</th><th>Tim</th><th>Wilayah / Lokasi</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php $locationIds = array_map('intval', array_column($wilayah, 'id')); ?>
                    <?php foreach ($checkers as $checker): $formId = 'checker-form-' . (int)$checker['id']; ?>
                        <tr>
                            <td><?= html_escape($checker['nm_karyawan']) ?></td>
                            <td><?= html_escape($checker['username']) ?></td>
                            <td><select class="form-control" name="tim" form="<?= $formId ?>" required aria-label="Tim <?= html_escape($checker['username']) ?>">
                                <?php if (!in_array((int)$checker['tim'], [1,2], true)): ?><option value="" selected>Pilih tim</option><?php endif; ?>
                                <?php foreach ([1,2] as $team): ?><option value="<?= $team ?>" <?= (int)$checker['tim'] === $team ? 'selected' : '' ?>>Tim <?= $team ?></option><?php endforeach; ?>
                            </select></td>
                            <td><select class="form-control" name="wilayah" form="<?= $formId ?>" required aria-label="Wilayah <?= html_escape($checker['username']) ?>">
                                <?php if (!in_array((int)$checker['wilayah'], $locationIds, true)): ?><option value="" selected>Pilih wilayah</option><?php endif; ?>
                                <?php foreach ($wilayah as $location): ?><option value="<?= (int)$location['id'] ?>" <?= (int)$checker['wilayah'] === (int)$location['id'] ? 'selected' : '' ?>>#<?= (int)$location['id'] ?> — <?= html_escape($location['nama_wilayah']) ?></option><?php endforeach; ?>
                            </select></td>
                            <td><form id="<?= $formId ?>" method="post" action="<?= base_url('master/wilayah/checker/save') ?>">
                                <input type="hidden" name="action_token" value="<?= html_escape($action_token) ?>">
                                <input type="hidden" name="checker_id" value="<?= (int)$checker['id'] ?>">
                                <input type="hidden" name="original_tim" value="<?= (int)$checker['tim'] ?>">
                                <input type="hidden" name="original_wilayah" value="<?= (int)$checker['wilayah'] ?>">
                                <?php if ($this->config->item('csrf_protection')): ?><input type="hidden" name="<?= html_escape($this->security->get_csrf_token_name()) ?>" value="<?= html_escape($this->security->get_csrf_hash()) ?>"><?php endif; ?>
                                <button class="btn btn-sm btn-primary" type="submit" aria-label="Simpan penugasan <?= html_escape($checker['username']) ?>">Simpan penugasan</button>
                            </form></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$checkers): ?><tr><td colspan="5">Belum ada akun checker.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>

</section><section data-wa-panel id="supervisor-panel">
        <div class="card" id="cakupan-supervisor">
            <div class="card-header"><h2 class="card-title">Cakupan wilayah supervisor</h2></div>
            <div class="card-body">
                <p>Pilih supervisor, centang lokasi yang menjadi tanggung jawabnya, lalu simpan. Perubahan berlaku ketika supervisor memuat ulang halaman Supervisi Opname.</p>
                <p class="text-muted">Minimal satu lokasi per supervisor. Lokasi dapat ditangani beberapa supervisor, termasuk Admin Supervisor.</p>
                <?php if (!$supervisors): ?><p class="text-muted">Belum ada akun supervisor.</p><?php endif; ?>
                <?php foreach ($supervisors as $supervisor): ?>
                    <details class="border rounded p-3 mb-3">
                        <summary class="font-weight-bold">
                            <?= html_escape($supervisor['nm_karyawan']) ?> (<?= html_escape($supervisor['username']) ?>)
                            <span class="badge badge-info"><?= count($supervisor['coverage_ids']) ?> wilayah</span>
                        </summary>
                        <p class="text-muted mt-2">Cakupan saat ini:
                            <?php $labels = []; foreach ($wilayah as $location) {
                                if (in_array((int)$location['id'], $supervisor['coverage_ids'], true)) $labels[] = '#' . $location['id'] . ' ' . $location['nama_wilayah'];
                            } ?>
                            <?= html_escape(implode('; ', $labels) ?: 'Belum ada wilayah yang tersedia') ?>
                        </p>
                        <form method="post" action="<?= base_url('master/wilayah/supervisor/save') ?>">
                            <input type="hidden" name="action_token" value="<?= html_escape($action_token) ?>">
                            <input type="hidden" name="supervisor_id" value="<?= (int)$supervisor['id'] ?>">
                            <input type="hidden" name="original_coverage" value="<?= html_escape((string)$supervisor['wilayah_id']) ?>">
                            <?php if ($this->config->item('csrf_protection')): ?>
                                <input type="hidden" name="<?= html_escape($this->security->get_csrf_token_name()) ?>" value="<?= html_escape($this->security->get_csrf_hash()) ?>">
                            <?php endif; ?>
                            <fieldset><legend class="h6">Pilih lokasi untuk <?= html_escape($supervisor['username']) ?></legend>
                                <div class="row">
                                    <?php foreach ($wilayah as $location): ?>
                                        <div class="col-md-6 col-xl-4 mb-2">
                                            <label class="d-flex align-items-start font-weight-normal">
                                                <input class="mt-1 mr-2" type="checkbox" name="wilayah_ids[]" value="<?= (int)$location['id'] ?>" <?= in_array((int)$location['id'], $supervisor['coverage_ids'], true) ? 'checked' : '' ?>>
                                                <span>#<?= (int)$location['id'] ?> — <?= html_escape($location['nama_wilayah']) ?></span>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                            <button class="btn btn-primary mt-2" type="submit">Simpan cakupan <?= html_escape($supervisor['username']) ?></button>
                        </form>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>

</section></div></main></div>
<script src="<?= base_url('assets/js/wilayah-admin.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/wilayah-admin.js') ?>" defer></script>