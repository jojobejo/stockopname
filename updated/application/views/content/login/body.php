<div class="login-box">
  <!-- /.login-logo -->
  <div class="card card-outline card-primary">
    <div class="card-header text-center">
      <img src="<?= base_url('assets/images/karisma.png') ?>" style="width: 330px; height: 110px;" alt="">
    </div>
    <div class="card-body">
      <form action="<?= site_url('process') ?>" method="post">
        <div class="input-group mb-3">
          <input type="text" class="form-control" placeholder="Inputkan Username" id="user_isi" name="user_isi">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-user"></span>
            </div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" class="form-control" placeholder="Inputkan Password" id="pass_isi" name="pass_isi">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-lock"></span>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-sm">
            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
          </div>
        </div>
      </form>
      <div class="social-auth-links text-center mt-3 mb-2">
        <p class="text-muted small mb-2">- ATAU -</p>
        <a href="<?= html_escape($sso_login_url ?? site_url('sso/login')) ?>" class="btn btn-outline-primary btn-block">
          <i class="fas fa-shield-alt mr-2"></i> Login dengan Portal Karisma ERP (SSO)
        </a>
      </div>
      <?php if ($this->session->flashdata("gagal")) : ?>
        <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
          <div class="text-center"><?= html_escape((string)$this->session->flashdata("gagal")) ?></div>
        </div>
      <?php elseif ($this->session->flashdata("logout")) : ?>
        <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
          <div class="text-center"><?= html_escape((string)$this->session->flashdata("logout")) ?></div>
        </div>
      <?php elseif ($this->session->flashdata("edited")) : ?>
        <div class="alert alert-warning alert-dismissible fade show mt-3" role="alert">
          <div class="text-center"><?= html_escape((string)$this->session->flashdata("edited")) ?></div>
        </div>
      <?php endif ?>
    </div>
    <!-- /.card-body -->
  </div>
  <!-- /.card -->
</div>
