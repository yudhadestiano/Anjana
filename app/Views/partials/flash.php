<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="alert">
        <div><?= esc(session()->getFlashdata('success')) ?></div>
        <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-error" role="alert">
        <div><?= esc(session()->getFlashdata('error')) ?></div>
        <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
    </div>
<?php endif; ?>

<?php $errors = session()->getFlashdata('errors'); ?>
<?php if (is_array($errors) && $errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <div>
            <strong>Periksa kembali input Anda:</strong>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= esc($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
    </div>
<?php endif; ?>
