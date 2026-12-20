<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\GtmProspectService;

$pInfo = GtmProspectService::PRIORITY_LEVELS[$prospect['prioritas_level']] ?? GtmProspectService::PRIORITY_LEVELS['PRIORITAS_3'];
?>
<div style="margin-bottom:14px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
    <a href="<?= site_url('gtm/prospek') ?>" class="btn btn-secondary btn-sm">&larr; Kembali ke Antrean Prospek Prioritas</a>
    <div>
        <span class="badge <?= esc($pInfo['badge']) ?>">
            Skor Saat Ini: <?= (int) $prospect['skor_total'] ?>/100 &bull; <?= esc($pInfo['label']) ?>
        </span>
    </div>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:18px;">
    <div class="card">
        <div class="card-header">
            <h3>Edit Data &amp; Skor Prospek</h3>
        </div>
        <div class="card-body">
            <form method="post" action="<?= site_url('gtm/prospek/update/' . (int) $prospect['id']) ?>">
                <?= csrf_field() ?>
                <?= view('gtm/prospek/_form_fields', ['prospect' => $prospect]) ?>
                <?php if (! empty($isLead) && ! empty($salesUsers)): ?>
                    <div style="margin-bottom:12px;">
                        <label class="form-label">PIC Sales Penanggung Jawab</label>
                        <select name="assigned_gtm_user_id" class="form-control">
                            <?php foreach ($salesUsers as $su): ?>
                                <option value="<?= (int) $su['id'] ?>" <?= (int) ($prospect['assigned_gtm_user_id'] ?? 0) === (int) $su['id'] ? 'selected' : '' ?>>
                                    <?= esc($su['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Pembaruan Prospek</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Generator Draf Pesan Outreach Cepat</h3>
        </div>
        <div class="card-body">
            <div style="margin-bottom:16px;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                    <strong style="font-size:13px;">Draf WhatsApp</strong>
                    <div style="display:flex; gap:6px;">
                        <button type="button" class="btn btn-secondary btn-sm" id="btnEditCopyWa">Salin Draf WA</button>
                        <?php if (! empty($drafts['wa_link'])): ?>
                            <a href="<?= esc($drafts['wa_link']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Kirim WhatsApp</a>
                        <?php endif; ?>
                    </div>
                </div>
                <textarea id="editWaDraft" rows="8" class="form-control" readonly style="font-size:12.5px;"><?= esc($drafts['whatsapp']) ?></textarea>
            </div>

            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                    <strong style="font-size:13px;">Draf Email (Trial 14 Hari)</strong>
                    <div style="display:flex; gap:6px;">
                        <button type="button" class="btn btn-secondary btn-sm" id="btnEditCopyEmail">Salin Draf Email</button>
                        <?php if (! empty($drafts['mailto_link'])): ?>
                            <a href="<?= esc($drafts['mailto_link']) ?>" class="btn btn-primary btn-sm">Buka Email</a>
                        <?php endif; ?>
                    </div>
                </div>
                <input type="text" id="editEmailSubject" class="form-control" readonly value="<?= esc($drafts['email_subject']) ?>" style="margin-bottom:6px; font-weight:600; font-size:12.5px;">
                <textarea id="editEmailBody" rows="9" class="form-control" readonly style="font-size:12.5px;"><?= esc($drafts['email_body']) ?></textarea>
            </div>
            <div id="editCopyFeedback" style="font-size:12px; color:#047857; margin-top:8px;"></div>
        </div>
    </div>
</div>

<script>
(function () {
    var fb = document.getElementById('editCopyFeedback');
    function copyVal(txt, label) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(txt).then(function () {
                if (fb) fb.textContent = label + ' berhasil disalin ke clipboard.';
            });
        }
    }
    document.getElementById('btnEditCopyWa')?.addEventListener('click', function () {
        copyVal(document.getElementById('editWaDraft').value, 'Draf WhatsApp');
    });
    document.getElementById('btnEditCopyEmail')?.addEventListener('click', function () {
        copyVal('Subjek: ' + document.getElementById('editEmailSubject').value + '\n\n' + document.getElementById('editEmailBody').value, 'Draf Email');
    });
})();
</script>
<?= $this->endSection() ?>
