<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<div class="card" style="max-width:520px;">
    <div class="card-header"><h3>Ubah Password Akun GTM</h3></div>
    <form method="post" action="<?= site_url('gtm/account/password') ?>">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="form-group">
                <label for="gtm_cur">Password Saat Ini *</label>
                <input type="password" id="gtm_cur" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="gtm_new">Password Baru (min. 8 karakter) *</label>
                <input type="password" id="gtm_new" name="new_password" class="form-control" minlength="8" required>
            </div>
            <div class="form-group">
                <label for="gtm_conf">Ulangi Password Baru *</label>
                <input type="password" id="gtm_conf" name="confirm_password" class="form-control" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Simpan Password Baru</button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
