<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<?php
$stages   = \App\Libraries\GtmLeadService::PIPELINE_STAGES;
$channels = \App\Libraries\GtmLeadService::CHANNELS;
$prioBadge = match ($lead['prioritas'] ?? 'LOW') {
    'HIGH'   => 'badge-danger',
    'MEDIUM' => 'badge-warning',
    default  => 'badge-secondary',
};
?>
<div style="margin-bottom:14px;">
    <a href="<?= site_url('gtm/dashboard') ?>" class="btn btn-secondary btn-sm">&larr; Kembali ke Pipeline CRM</a>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:18px;">
    <!-- Kolom Kiri: Enrichment Data & Update Stage -->
    <div style="display:flex; flex-direction:column; gap:18px;">
        <div class="card">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <h3>Enrichment Data &amp; Pipeline</h3>
                <div>
                    <span class="badge <?= strcasecmp((string) ($lead['status_sekolah'] ?? 'Swasta'), 'Negeri') === 0 ? 'badge-info' : 'badge-warning' ?>"><?= esc($lead['status_sekolah'] ?: 'Swasta') ?></span>
                    <span class="badge <?= $prioBadge ?>">Skor <?= (int) $lead['skor'] ?> &bull; <?= esc($lead['prioritas']) ?></span>
                    <span class="badge badge-info"><?= esc($lead['persona']) ?></span>
                </div>
            </div>
            <div class="card-body">
                <form method="post" action="<?= site_url('gtm/leads/update/' . (int) $lead['id']) ?>">
                    <?= csrf_field() ?>
                    <div style="margin-bottom:10px;">
                        <label class="form-label">Nama Sekolah</label>
                        <input type="text" name="nama_sekolah" value="<?= esc($lead['nama_sekolah']) ?>" class="form-control" required>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:10px; margin-bottom:10px;">
                        <div>
                            <label class="form-label">Jenjang</label>
                            <input type="text" name="jenjang" value="<?= esc($lead['jenjang']) ?>" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">Status Sekolah</label>
                            <select name="status_sekolah" class="form-control">
                                <option value="Swasta" <?= strcasecmp((string) ($lead['status_sekolah'] ?? 'Swasta'), 'Negeri') !== 0 ? 'selected' : '' ?>>Swasta</option>
                                <option value="Negeri" <?= strcasecmp((string) ($lead['status_sekolah'] ?? 'Swasta'), 'Negeri') === 0 ? 'selected' : '' ?>>Negeri</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Kota / Kab.</label>
                            <input type="text" name="kota" value="<?= esc($lead['kota'] ?? '') ?>" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">Jumlah Siswa</label>
                            <input type="number" name="jumlah_siswa" value="<?= esc($lead['jumlah_siswa'] ?? '') ?>" class="form-control" min="0" placeholder="150-800">
                        </div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:10px;">
                        <div>
                            <label class="form-label">Nama Kontak PIC</label>
                            <input type="text" name="nama_kontak" value="<?= esc($lead['nama_kontak'] ?? '') ?>" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">Jabatan (Menentukan Persona)</label>
                            <input type="text" name="jabatan" value="<?= esc($lead['jabatan'] ?? '') ?>" class="form-control" placeholder="Yayasan / Kepsek / Bendahara / TU">
                        </div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:10px;">
                        <div>
                            <label class="form-label">WhatsApp / Telepon</label>
                            <input type="text" name="telepon_wa" value="<?= esc($lead['telepon_wa'] ?? '') ?>" class="form-control" placeholder="62812xxxx">
                        </div>
                        <div>
                            <label class="form-label">Email Resmi</label>
                            <input type="email" name="email" value="<?= esc($lead['email'] ?? '') ?>" class="form-control">
                        </div>
                    </div>
                    <div style="margin-bottom:10px;">
                        <label class="form-label">Catatan Pain Point</label>
                        <textarea name="catatan_pain" rows="2" class="form-control"><?= esc($lead['catatan_pain'] ?? '') ?></textarea>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; margin-bottom:14px;">
                        <div>
                            <label class="form-label">Stage Pipeline</label>
                            <select name="pipeline_stage" class="form-control">
                                <?php foreach ($stages as $sk => $sl): ?>
                                    <option value="<?= $sk ?>" <?= ($lead['pipeline_stage'] ?? '') === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">PIC Sales</label>
                            <?php if (! empty($isLead)): ?>
                                <select name="assigned_gtm_user_id" class="form-control">
                                    <?php foreach ($salesUsers as $su): ?>
                                        <option value="<?= (int) $su['id'] ?>" <?= (int) ($lead['assigned_gtm_user_id'] ?? 0) === (int) $su['id'] ? 'selected' : '' ?>>
                                            <?= esc($su['nama']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input type="text" class="form-control" value="<?= esc(session()->get('gtm_nama') ?? 'PIC Anda') ?>" readonly>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label class="form-label">Jadwal Follow-Up</label>
                            <input type="date" name="next_follow_up_at" value="<?= esc($lead['next_follow_up_at'] ?? '') ?>" class="form-control">
                        </div>
                    </div>

                    <?php if (! empty($scored['reasons'])): ?>
                        <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:10px; padding:10px 12px; font-size:12.5px; margin-bottom:12px;">
                            <strong>Rincian Faktor Skor (<?= (int) $scored['skor'] ?>):</strong><br>
                            <?= esc(implode(' • ', $scored['reasons'])) ?>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan &amp; Hitung Ulang Skor</button>
                </form>
            </div>
        </div>

        <!-- Log Aktivitas Follow-Up -->
        <div class="card">
            <div class="card-header">
                <h3>Catat Aktivitas Outreach / Demo</h3>
            </div>
            <div class="card-body">
                <form method="post" action="<?= site_url('gtm/leads/log/' . (int) $lead['id']) ?>" style="margin-bottom:16px;">
                    <?= csrf_field() ?>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:10px;">
                        <div>
                            <label class="form-label">Channel</label>
                            <select name="channel" class="form-control">
                                <?php foreach ($channels as $ck => $cl): ?>
                                    <option value="<?= $ck ?>"><?= esc($cl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Ubah Stage (Opsional)</label>
                            <select name="pipeline_stage" class="form-control">
                                <option value="">-- Pertahankan Stage --</option>
                                <?php foreach ($stages as $sk => $sl): ?>
                                    <option value="<?= $sk ?>"><?= esc($sl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div style="margin-bottom:10px;">
                        <label class="form-label">Catatan Hasil Komunikasi</label>
                        <textarea name="note" rows="2" class="form-control" placeholder="Misal: Pesan pembuka WA sudah dikirim, menunggu balasan Kepsek" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">+ Simpan Log Aktivitas</button>
                </form>

                <?php if ($logs === []): ?>
                    <p style="font-size:13px; color:var(--text-muted); margin:0;">Belum ada catatan aktivitas follow-up.</p>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <?php foreach ($logs as $lg): ?>
                            <div style="padding:10px 12px; border-radius:10px; border:1px solid var(--border-color); font-size:13px;">
                                <div style="display:flex; justify-content:space-between; gap:8px; margin-bottom:4px;">
                                    <strong><span class="badge badge-info"><?= esc($lg['channel']) ?></span> <?= esc($lg['user_nama'] ?? 'Sales') ?></strong>
                                    <small style="color:var(--text-muted);"><?= esc($lg['created_at']) ?></small>
                                </div>
                                <div><?= esc($lg['note']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Draf Outreach Human-in-the-Loop -->
    <div class="card">
        <div class="card-header">
            <h3>Draft Outreach Siap Tinjau (Human-in-the-Loop)</h3>
        </div>
        <div class="card-body" style="display:flex; flex-direction:column; gap:16px;">
            <div style="padding:10px 12px; border-radius:10px; background:#FFFBEB; border:1px solid #FDE68A; font-size:12.5px; color:#92400E;">
                <strong>Pengingat Wajib:</strong> Tinjau dan sesuaikan draf di bawah sebelum Anda mengirimnya secara manual via WhatsApp/Email ke pihak sekolah.
            </div>

            <?php
            $draftBlocks = [
                ['id' => 'draftOpen', 'title' => '1. Pesan Pembuka (WhatsApp / Email Singkat)', 'text' => $drafts['opening']],
                ['id' => 'draftFu3',  'title' => '2. Follow-Up Hari ke-3 (Sesuai Persona: ' . $lead['persona'] . ')', 'text' => $drafts['followup_3']],
                ['id' => 'draftFu7',  'title' => '3. Follow-Up Hari ke-7 (Penawaran Demo 15 Menit)', 'text' => $drafts['followup_7']],
            ];
            ?>

            <?php foreach ($draftBlocks as $blk): ?>
                <div style="border:1px solid var(--border-color); border-radius:12px; padding:12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                        <strong style="font-size:13.5px;"><?= esc($blk['title']) ?></strong>
                        <button type="button" class="btn btn-outline btn-sm copy-draft-btn" data-target="<?= esc($blk['id']) ?>">Salin Teks</button>
                    </div>
                    <textarea id="<?= esc($blk['id']) ?>" rows="5" class="form-control" style="font-size:13px;" readonly><?= esc($blk['text']) ?></textarea>
                </div>
            <?php endforeach; ?>

            <?php if (! empty($lead['telepon_wa']) && \App\Libraries\GtmLeadService::isMobileWhatsApp($lead['telepon_wa'])): ?>
                <a href="https://wa.me/<?= rawurlencode((string) $lead['telepon_wa']) ?>?text=<?= rawurlencode((string) ($drafts['opening'] ?? '')) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm" style="text-align:center;">
                    Buka Chat WhatsApp (<?= esc($lead['telepon_wa']) ?>) &rarr;
                </a>
            <?php elseif (! empty($lead['telepon_wa'])): ?>
                <div style="font-size:12.5px; color:var(--text-muted); padding:8px 10px; border:1px solid var(--border-color); border-radius:8px;">
                    Telepon Kantor (non-WA seluler): <code><?= esc($lead['telepon_wa']) ?></code>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.copy-draft-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var el = document.getElementById(this.dataset.target);
        if (!el) return;
        el.select();
        navigator.clipboard.writeText(el.value).then(() => {
            var orig = btn.textContent;
            btn.textContent = 'Tersalin!';
            setTimeout(() => { btn.textContent = orig; }, 1400);
        });
    });
});
</script>
<?= $this->endSection() ?>
