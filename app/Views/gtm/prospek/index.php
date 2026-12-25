<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\GtmProspectService;

$priorities = GtmProspectService::PRIORITY_LEVELS;
$statuses   = GtmProspectService::PROSPECT_STATUSES;
?>

<!-- Ringkasan Jumlah Prospek per Level Prioritas -->
<style>
.gtm-prospek-summary-row {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 16px !important;
    width: 100%;
    margin-bottom: 20px;
}
@media (max-width: 1100px) {
    .gtm-prospek-summary-row {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
}
@media (max-width: 600px) {
    .gtm-prospek-summary-row {
        grid-template-columns: 1fr !important;
    }
}
</style>
<div class="geex-content__summary__count gtm-prospek-summary-row">
        <a href="<?= site_url('gtm/prospek') ?>" class="geex-content__summary__count__single primay-bg" style="text-decoration:none;">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) ($summary['total'] ?? 0) ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Total Antrean Prospek</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-list-ul" style="color:#AB54DB; font-size:26px;"></i>
            </div>
        </a>

        <a href="<?= site_url('gtm/prospek?prioritas_level=PRIORITAS_1') ?>" class="geex-content__summary__count__single danger-bg" style="text-decoration:none;">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) ($summary['PRIORITAS_1'] ?? 0) ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Prioritas 1 (80&ndash;100 &bull; Sangat Tinggi)</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-fire" style="color:#FF5B5B; font-size:26px;"></i>
            </div>
        </a>

        <a href="<?= site_url('gtm/prospek?prioritas_level=PRIORITAS_2') ?>" class="geex-content__summary__count__single warning-bg" style="text-decoration:none;">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) ($summary['PRIORITAS_2'] ?? 0) ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Prioritas 2 (50&ndash;79 &bull; Menengah)</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-bolt" style="color:#D97706; font-size:26px;"></i>
            </div>
        </a>

        <a href="<?= site_url('gtm/prospek?prioritas_level=PRIORITAS_3') ?>" class="geex-content__summary__count__single success-bg" style="text-decoration:none;">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) ($summary['PRIORITAS_3'] ?? 0) ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Prioritas 3 (0&ndash;49 &bull; Rendah / Pantau)</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-eye" style="color:#00A389; font-size:26px;"></i>
            </div>
        </a>
</div>

<!-- Form Tambah Prospek & Kalkulator Skor Real-Time -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <h3>Tambah Prospek Baru &amp; Penilaian Skor Prioritas (0&ndash;100)</h3>
        <span class="badge badge-info">Urutan Antrean: Skor Total Tertinggi &rarr; Terbaru Diperbarui</span>
    </div>
    <div class="card-body">
        <form method="post" action="<?= site_url('gtm/prospek/store') ?>">
            <?= csrf_field() ?>
            <?= view('gtm/prospek/_form_fields', ['prospect' => []]) ?>
            <button type="submit" class="btn btn-primary btn-sm">+ Simpan Prospek ke Antrean Prioritas</button>
        </form>
    </div>
</div>

<!-- Antrean Prioritas Prospek -->
<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0;">Antrean Prioritas Prospek GTM (<?= count($prospects) ?>)</h3>
            <small style="color:var(--text-muted);">Diurutkan otomatis berdasarkan <code>skor_total DESC</code> lalu <code>updated_at DESC</code> (berkelanjutan tanpa batas waktu).</small>
        </div>

        <form method="get" action="<?= site_url('gtm/prospek') ?>" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control" placeholder="Cari sekolah, kota/kecamatan, kontak..." style="width:225px;">
            <select name="prioritas_level" class="form-control" style="width:205px;">
                <option value="">Semua Level Prioritas</option>
                <?php foreach ($priorities as $pk => $pInfo): ?>
                    <option value="<?= esc($pk) ?>" <?= $filters['prioritas_level'] === $pk ? 'selected' : '' ?>>
                        <?= esc($pInfo['range'] . ' — ' . $pInfo['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status_prospek" class="form-control" style="width:155px;">
                <option value="">Semua Status</option>
                <?php foreach ($statuses as $sk => $sl): ?>
                    <option value="<?= esc($sk) ?>" <?= $filters['status_prospek'] === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="<?= site_url('gtm/prospek') ?>" class="btn btn-secondary btn-sm">Reset</a>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:125px;">Skor &amp; Prioritas</th>
                    <th style="min-width:210px;">Sekolah &amp; Wilayah</th>
                    <th style="min-width:185px;">Kontak PIC</th>
                    <th style="min-width:170px;">Rincian Komponen</th>
                    <th style="min-width:185px;">Sudut Pesan &amp; Status</th>
                    <th style="min-width:220px;">Aksi &amp; Outreach</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($prospects === []): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding:26px; color:var(--text-muted);">
                            Belum ada prospek sesuai filter. Tambahkan prospek baru melalui kalkulator di atas.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($prospects as $row): ?>
                        <?php
                        $pid   = (int) $row['id'];
                        $pInfo = $priorities[$row['prioritas_level']] ?? $priorities['PRIORITAS_3'];
                        $stKey = (string) ($row['status_prospek'] ?? 'baru');
                        ?>
                        <tr>
                            <td>
                                <div style="font-size:20px; font-weight:800; line-height:1.1;"><?= (int) $row['skor_total'] ?><span style="font-size:12px; font-weight:500; color:var(--text-muted);">/100</span></div>
                                <span class="badge <?= esc($pInfo['badge']) ?>" style="margin-top:4px; font-size:11px;">
                                    <?= esc($pInfo['short']) ?> (<?= esc($pInfo['range']) ?>)
                                </span>
                            </td>
                            <td>
                                <strong><?= esc($row['nama_sekolah']) ?></strong>
                                <span class="badge <?= $row['status_sekolah'] === 'Negeri' ? 'badge-info' : 'badge-warning' ?>" style="font-size:10.5px; margin-left:4px;">
                                    <?= esc($row['status_sekolah']) ?>
                                </span><br>
                                <small style="color:var(--text-muted);">
                                    <?= esc($row['jenjang']) ?> &bull; <?= esc($row['kota_kecamatan'] ?: '-') ?>
                                </small>
                                <?php if (! empty($row['catatan_follow_up'])): ?>
                                    <div style="margin-top:4px; font-size:11.5px; color:#475569;"><?= esc(mb_strimwidth((string) $row['catatan_follow_up'], 0, 90, '...')) ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:12.5px;">
                                <strong><?= esc($row['nama_kontak'] ?: '-') ?></strong>
                                <?php if (! empty($row['jabatan_kontak'])): ?>
                                    <br><small style="color:var(--text-muted);"><?= esc($row['jabatan_kontak']) ?></small>
                                <?php endif; ?>
                                <div style="margin-top:2px; font-size:12px;">
                                    WA: <?= esc($row['no_wa'] ?: '-') ?><br>
                                    Email: <?= esc($row['email'] ?: '-') ?>
                                </div>
                            </td>
                            <td style="font-size:11.5px; color:var(--text-muted);">
                                Segmen: <strong><?= (int) $row['skor_segmen'] ?></strong>/35<br>
                                Kontak: <strong><?= (int) $row['skor_kontak'] ?></strong>/25<br>
                                Kebutuhan: <strong><?= (int) $row['skor_kebutuhan'] ?></strong>/25<br>
                                Akses: <strong><?= (int) $row['skor_akses'] ?></strong>/15
                            </td>
                            <td>
                                <span class="badge badge-info" style="font-size:11px; margin-bottom:6px;"><?= esc($row['sudut_pesan']) ?></span>
                                <form method="post" action="<?= site_url('gtm/prospek/status/' . $pid) ?>">
                                    <?= csrf_field() ?>
                                    <select name="status_prospek" class="form-control" style="font-size:12px; padding:4px 8px;" onchange="this.form.submit()">
                                        <?php foreach ($statuses as $sk => $sl): ?>
                                            <option value="<?= esc($sk) ?>" <?= $stKey === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                                <small style="color:var(--text-muted); display:block; margin-top:4px;">PIC: <?= esc($row['pic_sales_nama'] ?: '-') ?> &bull; Upd: <?= esc((string) ($row['updated_at'] ?? '-')) ?></small>
                            </td>
                            <td>
                                <div style="display:flex; flex-direction:column; gap:6px;">
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm js-open-draft"
                                        data-id="<?= $pid ?>"
                                        data-school="<?= esc($row['nama_sekolah']) ?>"
                                    >
                                        Buat / Salin Draf WA &amp; Email
                                    </button>
                                    <a href="<?= site_url('gtm/chat/from-prospect/' . $pid) ?>" class="btn btn-sm" style="background:#059669; color:#fff; text-align:center;">
                                        <i class="uil uil-whatsapp"></i> Chat WA AI
                                    </a>
                                    <div style="display:flex; gap:6px;">
                                        <a href="<?= site_url('gtm/prospek/edit/' . $pid) ?>" class="btn btn-secondary btn-sm" style="flex:1; text-align:center;">Edit</a>
                                        <?php if (! empty($isLead)): ?>
                                            <form method="post" action="<?= site_url('gtm/prospek/delete/' . $pid) ?>" onsubmit="return confirm('Hapus prospek ini dari antrean?');" style="flex:1;">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm" style="width:100%;">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Generator Draf Pesan Outreach Cepat (WhatsApp & Email) -->
<div class="modal-backdrop" id="modalOutreachDraft">
    <div class="modal" style="max-width:680px;">
        <div class="modal-header">
            <h3>Draf Pesan Outreach Cepat &mdash; <span id="draftModalSchool">Sekolah</span></h3>
            <button type="button" class="alert-close" data-close-modal="modalOutreachDraft">&times;</button>
        </div>
        <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
            <div style="margin-bottom:16px;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                    <strong style="font-size:13.5px;">1. Draf Pesan WhatsApp (Trial 14 Hari Anjana)</strong>
                    <div style="display:flex; gap:6px;">
                        <button type="button" class="btn btn-secondary btn-sm" id="btnCopyWaDraft">Salin Draf WA</button>
                        <a href="#" target="_blank" rel="noopener" class="btn btn-primary btn-sm" id="btnOpenWaLink" style="display:none;">Buka WhatsApp</a>
                    </div>
                </div>
                <textarea id="draftWaText" rows="7" class="form-control" readonly style="font-size:12.5px;"></textarea>
            </div>

            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                    <strong style="font-size:13.5px;">2. Draf Email Outreach</strong>
                    <div style="display:flex; gap:6px;">
                        <button type="button" class="btn btn-secondary btn-sm" id="btnCopyEmailDraft">Salin Draf Email</button>
                        <a href="#" class="btn btn-primary btn-sm" id="btnOpenMailto" style="display:none;">Buka Aplikasi Email</a>
                    </div>
                </div>
                <input type="text" id="draftEmailSubject" class="form-control" readonly style="margin-bottom:6px; font-weight:600; font-size:12.5px;">
                <textarea id="draftEmailBody" rows="9" class="form-control" readonly style="font-size:12.5px;"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <span id="draftCopyStatus" style="font-size:12px; color:#047857; margin-right:auto;"></span>
            <button type="button" class="btn btn-secondary" data-close-modal="modalOutreachDraft">Tutup</button>
        </div>
    </div>
</div>

<script>
(function () {
    var draftsMap = <?= json_encode($draftsById, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    var modal = document.getElementById('modalOutreachDraft');
    var schoolTitle = document.getElementById('draftModalSchool');
    var waArea = document.getElementById('draftWaText');
    var emailSub = document.getElementById('draftEmailSubject');
    var emailBody = document.getElementById('draftEmailBody');
    var waLinkBtn = document.getElementById('btnOpenWaLink');
    var mailBtn = document.getElementById('btnOpenMailto');
    var copyStatus = document.getElementById('draftCopyStatus');

    document.querySelectorAll('.js-open-draft').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var pid = btn.dataset.id;
            var d = draftsMap[pid];
            if (!d || !modal) return;
            schoolTitle.textContent = btn.dataset.school || 'Prospek';
            waArea.value = d.whatsapp || '';
            emailSub.value = d.email_subject || '';
            emailBody.value = d.email_body || '';
            copyStatus.textContent = '';

            if (d.wa_link) {
                waLinkBtn.href = d.wa_link;
                waLinkBtn.style.display = 'inline-flex';
            } else {
                waLinkBtn.style.display = 'none';
            }
            if (d.mailto_link) {
                mailBtn.href = d.mailto_link;
                mailBtn.style.display = 'inline-flex';
            } else {
                mailBtn.style.display = 'none';
            }
            modal.classList.add('open');
        });
    });

    function copyText(text, label) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                copyStatus.textContent = label + ' berhasil disalin ke clipboard.';
            });
        } else {
            var tmp = document.createElement('textarea');
            tmp.value = text;
            document.body.appendChild(tmp);
            tmp.select();
            document.execCommand('copy');
            document.body.removeChild(tmp);
            copyStatus.textContent = label + ' berhasil disalin.';
        }
    }

    document.getElementById('btnCopyWaDraft')?.addEventListener('click', function () {
        copyText(waArea.value, 'Draf WhatsApp');
    });
    document.getElementById('btnCopyEmailDraft')?.addEventListener('click', function () {
        copyText('Subjek: ' + emailSub.value + '\n\n' + emailBody.value, 'Draf Email');
    });
})();
</script>
<?= $this->endSection() ?>
