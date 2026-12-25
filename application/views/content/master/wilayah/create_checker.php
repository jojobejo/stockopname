<details class="card wa-create" id="tambah-checker" <?= $checker_draft ? 'open' : '' ?>>
    <summary class="card-header"><span><i class="fas fa-user-plus mr-2" aria-hidden="true"></i>Tambah akun checker</span><small>Password awal 1234</small></summary>
    <form class="card-body" id="create-checker-form" method="post" action="<?= base_url('master/wilayah/checker/create') ?>">
        <input type="hidden" name="action_token" value="<?= html_escape($action_token) ?>">
        <?php if ($this->config->item('csrf_protection')): ?><input type="hidden" name="<?= html_escape($this->security->get_csrf_token_name()) ?>" value="<?= html_escape($this->security->get_csrf_hash()) ?>"><?php endif; ?>
        <p class="text-muted">Isi identitas, pilih penugasan, lalu buat akun. Username otomatis menjadi huruf kecil.</p>
        <div class="wa-form-grid">
            <div><label for="checker-name">Nama checker</label><input id="checker-name" class="form-control" name="nm_karyawan" maxlength="100" required autocomplete="off" value="<?= html_escape($checker_draft['nm_karyawan'] ?? '') ?>" placeholder="Nama lengkap checker"></div>
            <div><label for="checker-username">Username</label><input id="checker-username" class="form-control" name="username" minlength="2" maxlength="50" pattern="[a-z0-9][a-z0-9_]{1,49}" required autocapitalize="none" spellcheck="false" autocomplete="off" value="<?= html_escape(strtolower($checker_draft['username'] ?? '')) ?>" placeholder="contoh: dewi_2"><small class="text-muted">2–50 karakter: huruf kecil, angka, atau garis bawah.</small></div>
            <div><label for="checker-team">Tim</label><select id="checker-team" class="form-control" name="tim" required><option value="">Pilih tim</option><?php foreach ([1,2] as $team): ?><option value="<?= $team ?>" <?= (string)($checker_draft['tim'] ?? '') === (string)$team ? 'selected' : '' ?>>Tim <?= $team ?></option><?php endforeach; ?></select></div>
            <div><label for="checker-location">Wilayah / Lokasi</label><select id="checker-location" class="form-control" name="wilayah" required><option value="">Pilih wilayah</option><?php foreach ($wilayah as $location): ?><option value="<?= (int)$location['id'] ?>" <?= (string)($checker_draft['wilayah'] ?? '') === (string)$location['id'] ? 'selected' : '' ?>>#<?= (int)$location['id'] ?> — <?= html_escape($location['nama_wilayah']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="wa-create-footer"><div><strong id="checker-preview">Akun checker baru</strong><small>Password awal: <b>1234</b> · Akses input Stockopname</small><progress id="checker-progress" max="4" value="0" aria-label="Kelengkapan formulir akun"></progress></div><button class="btn btn-primary" type="submit">Buat akun checker <i class="fas fa-arrow-right ml-2" aria-hidden="true"></i></button></div>
    </form>
</details>
