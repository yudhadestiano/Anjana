<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(195px, 1fr)); gap:14px; margin-bottom:20px;">
    <div class="geex-content__summary__count__single primay-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= (int) $totalProjects ?></h4>
            <p class="geex-content__summary__count__single__subtitle">Total Proyek Video</p>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-video" style="color:#AB54DB; font-size:24px;"></i>
        </div>
    </div>
    <div class="geex-content__summary__count__single" style="background:linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%) !important;">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= (int) (($countsByStatus['ide'] ?? 0) + ($countsByStatus['copywriting'] ?? 0)) ?></h4>
            <p class="geex-content__summary__count__single__subtitle">1-2. Ide &amp; Copywriter</p>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-lightbulb-alt" style="color:#2563EB; font-size:24px;"></i>
        </div>
    </div>
    <div class="geex-content__summary__count__single danger-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= (int) (($countsByStatus['narasi'] ?? 0) + ($countsByStatus['editing'] ?? 0)) ?></h4>
            <p class="geex-content__summary__count__single__subtitle">3-4. Narator &amp; Editor</p>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-microphone" style="color:#FF5B5B; font-size:24px;"></i>
        </div>
    </div>
    <div class="geex-content__summary__count__single warning-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= (int) (($countsByStatus['review_publisher'] ?? 0) + ($countsByStatus['revisi'] ?? 0)) ?></h4>
            <p class="geex-content__summary__count__single__subtitle">5. QC Publisher / Revisi</p>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-clipboard-notes" style="color:#D97706; font-size:24px;"></i>
        </div>
    </div>
    <div class="geex-content__summary__count__single success-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= (int) ($countsByStatus['published'] ?? 0) ?></h4>
            <p class="geex-content__summary__count__single__subtitle">Published</p>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-check-circle" style="color:#00A389; font-size:24px;"></i>
        </div>
    </div>
</div>

<!-- Ringkasan 5 Role Agent Terpisah: Video Marketing -->
<div class="card" style="margin-bottom:18px;">
    <div class="card-header" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
        <div>
            <h3 style="margin:0;">Alur Agent Terpisah: Video Marketing (5 Role)</h3>
            <span style="font-size:12.5px; color:var(--text-muted);">
                Definisi agent terpisah berada di folder <code>Video Marketing/</code> &bull; Terintegrasi langsung dengan pipeline produksi di bawah.
            </span>
        </div>
        <?php if ($geminiConfigured): ?>
            <span style="padding:5px 11px; border-radius:999px; font-size:12px; font-weight:600; background:#ECFDF5; color:#047857; border:1px solid #A7F3D0;">
                &#9679; Gemini AI Siap (<?= esc($geminiModel) ?>)
            </span>
        <?php else: ?>
            <span style="padding:5px 11px; border-radius:999px; font-size:12px; font-weight:600; background:#FFFBEB; color:#B45309; border:1px solid #FDE68A;">
                &#9679; Mode Template Standar
            </span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:10px;">
            <div style="padding:10px 12px; border-radius:10px; background:#F8FAFC; border:1px solid #E2E8F0;">
                <div style="font-size:11.5px; font-weight:700; color:#2563EB;">1. Content Creator Ide</div>
                <div style="font-size:12px; color:#475569; margin-top:4px;">Cari bahan, riset pain point sekolah &amp; referensi visual UI Anjana.</div>
            </div>
            <div style="padding:10px 12px; border-radius:10px; background:#F8FAFC; border:1px solid #E2E8F0;">
                <div style="font-size:11.5px; font-weight:700; color:#7C3AED;">2. Copywriter</div>
                <div style="font-size:12px; color:#475569; margin-top:4px;">Arahkan video: hook 3 detik, naskah, alur adegan &amp; CTA demo/trial.</div>
            </div>
            <div style="padding:10px 12px; border-radius:10px; background:#F8FAFC; border:1px solid #E2E8F0;">
                <div style="font-size:11.5px; font-weight:700; color:#0D9488;">3. Narator</div>
                <div style="font-size:12px; color:#475569; margin-top:4px;">Ubah teks jadi audio voiceover / TTS / video presenter narasi.</div>
            </div>
            <div style="padding:10px 12px; border-radius:10px; background:#F8FAFC; border:1px solid #E2E8F0;">
                <div style="font-size:11.5px; font-weight:700; color:#EA580C;">4. Video Editor</div>
                <div style="font-size:12px; color:#475569; margin-top:4px;">Rakit screen recording Anjana, suara narator, subtitle &amp; render MP4.</div>
            </div>
            <div style="padding:10px 12px; border-radius:10px; background:#F8FAFC; border:1px solid #E2E8F0;">
                <div style="font-size:11.5px; font-weight:700; color:#059669;">5. Publisher</div>
                <div style="font-size:12px; color:#475569; margin-top:4px;">Cek semua konten, validasi klaim/subtitle, caption &amp; jadwal tayang.</div>
            </div>
        </div>
    </div>
</div>

<!-- Form Buat Proyek Video Baru -->
<div class="card" style="margin-bottom:18px;">
    <div class="card-header">
        <h3 style="margin:0;">Buat Proyek Video Marketing Baru</h3>
    </div>
    <div class="card-body">
        <form method="post" action="<?= site_url('gtm/video/store') ?>">
            <?= csrf_field() ?>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; margin-bottom:12px;">
                <div style="grid-column:span 2; min-width:240px;">
                    <label class="form-label" for="vidTopic">Topik / Ide Utama Video *</label>
                    <input id="vidTopic" type="text" name="topic" class="form-control" placeholder="Contoh: Berhenti Rekap Pembayaran Daftar Ulang PPDB di WhatsApp" required>
                </div>
                <div>
                    <label class="form-label" for="vidTitle">Judul Kerja (Opsional)</label>
                    <input id="vidTitle" type="text" name="title" class="form-control" placeholder="Kosongkan agar dibuat otomatis AI">
                </div>
                <div>
                    <label class="form-label" for="vidPersona">Target Persona</label>
                    <select id="vidPersona" name="target_persona" class="form-control">
                        <?php foreach ($personaOptions as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>"><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="vidJenjang">Jenjang Sekolah</label>
                    <select id="vidJenjang" name="jenjang" class="form-control">
                        <?php foreach ($jenjangOptions as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>"><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="vidPlatform">Platform Target</label>
                    <select id="vidPlatform" name="platform" class="form-control">
                        <?php foreach ($platformOptions as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>"><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="vidDuration">Target Durasi</label>
                    <select id="vidDuration" name="duration_target" class="form-control">
                        <?php foreach ($durationOptions as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>"><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="margin-bottom:12px;">
                <label class="form-label" for="vidNotes">Bahan / Catatan Khusus Content Creator (Opsional)</label>
                <input id="vidNotes" type="text" name="notes" class="form-control" placeholder="Contoh: Tampilkan halaman status PPDB bertoken & role Finance terpisah">
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                <?php if (! empty($canAutoRender)): ?>
                    <button type="submit" name="generate_ai" value="render_video" class="btn btn-primary btn-sm" style="background:#EA580C !important; border-color:#EA580C !important; color:#ffffff !important;">
                        &#9658; Buat Langsung Video 30&ndash;45 Detik (MP4 + Suara AI)
                    </button>
                <?php else: ?>
                    <button type="button" class="btn btn-secondary btn-sm" disabled title="Auto-render MP4 membutuhkan Python, FFmpeg, dan fungsi proc_open aktif di server" style="opacity:0.65; cursor:not-allowed;">
                        &#9658; Render MP4 Otomatis (Tidak Tersedia di Hosting Ini)
                    </button>
                <?php endif; ?>
                <button type="submit" name="generate_ai" value="1" class="btn btn-primary btn-sm">
                    Buat + Generate Ide, Script &amp; Narasi (Gemini AI)
                </button>
                <button type="submit" name="generate_ai" value="0" class="btn btn-secondary btn-sm">
                    Simpan Draft Manual (Mulai dari Ide)
                </button>
            </div>
            <?php if (empty($canAutoRender)): ?>
                <div style="margin-top:10px; padding:9px 12px; border-radius:8px; background:#FFFBEB; border:1px solid #FDE68A; font-size:12px; color:#92400E;">
                    <strong>Catatan Server Hosting:</strong> Render MP4 otomatis di server belum aktif karena hosting menonaktifkan eksekusi proses sistem (<code>proc_open</code>/<code>exec</code>) atau Python+FFmpeg belum terpasang. Anda tetap bisa menekan <strong>Buat + Generate Ide, Script &amp; Narasi (Gemini AI)</strong> lalu mengunggah video final MP4 di Workspace Video.
                </div>
            <?php endif; ?>
            <div id="vidRenderHint" style="display:none; margin-top:10px; font-size:12.5px; color:#1D4ED8; font-weight:600;">
                Sedang menyusun naskah, membuat suara narasi AI, dan merender file MP4 30&ndash;45 detik (sekitar 15&ndash;30 detik)...
            </div>
        </form>
    </div>
</div>

<!-- Daftar Produksi Video -->
<div class="card">
    <div class="card-header" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
        <h3 style="margin:0;">Pipeline Produksi Video Marketing (<?= count($projects) ?>)</h3>
        <form method="get" action="<?= site_url('gtm/video') ?>" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
            <select name="status" class="form-control" style="max-width:220px;">
                <option value="">Semua Tahap / Role</option>
                <?php foreach ($statusLabels as $k => $lbl): ?>
                    <option value="<?= esc($k) ?>" <?= $filterStatus === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" value="<?= esc($search) ?>" class="form-control" style="max-width:210px;" placeholder="Cari judul/topik...">
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
        </form>
    </div>
    <div class="card-body" style="padding:0; overflow-x:auto;">
        <?php if ($projects === []): ?>
            <div style="padding:28px; text-align:center; color:var(--text-muted);">
                Belum ada proyek video marketing. Gunakan form di atas untuk memulai produksi video bersama tim agent <strong>Video Marketing</strong>.
            </div>
        <?php else: ?>
            <table class="table" style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid #E2E8F0; text-align:left; font-size:12px; color:#64748B;">
                        <th style="padding:12px 14px;">JUDUL &amp; TOPIK</th>
                        <th style="padding:12px 14px;">PERSONA / PLATFORM</th>
                        <th style="padding:12px 14px;">TAHAP ROLE AKTIF</th>
                        <th style="padding:12px 14px;">ASET NARASI &amp; VIDEO</th>
                        <th style="padding:12px 14px;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $p): ?>
                        <?php
                        $st    = (string) ($p['status'] ?? 'ide');
                        $stLbl = $statusLabels[$st] ?? $st;
                        $badgeBg = match ($st) {
                            'published'        => '#ECFDF5',
                            'review_publisher' => '#FEF3C7',
                            'revisi'           => '#FEF2F2',
                            'editing'          => '#EDE9FE',
                            'narasi'           => '#CCFBF1',
                            'copywriting'      => '#DBEAFE',
                            default            => '#F1F5F9',
                        };
                        $badgeColor = match ($st) {
                            'published'        => '#047857',
                            'review_publisher' => '#B45309',
                            'revisi'           => '#B91C1C',
                            'editing'          => '#6D28D9',
                            'narasi'           => '#0F766E',
                            'copywriting'      => '#1D4ED8',
                            default            => '#475569',
                        };
                        ?>
                        <tr style="border-bottom:1px solid #F1F5F9;">
                            <td style="padding:12px 14px;">
                                <a href="<?= site_url('gtm/video/' . (int) $p['id']) ?>" style="font-weight:700; color:#1E293B; text-decoration:none;">
                                    <?= esc((string) $p['title']) ?>
                                </a>
                                <div style="font-size:12px; color:#64748B; margin-top:2px;"><?= esc((string) $p['topic']) ?></div>
                            </td>
                            <td style="padding:12px 14px; font-size:12.5px;">
                                <strong><?= esc((string) $p['target_persona']) ?></strong> (<?= esc((string) $p['jenjang']) ?>)
                                <div style="color:#64748B;"><?= esc((string) $p['platform']) ?> &bull; <?= esc((string) $p['duration_target']) ?></div>
                            </td>
                            <td style="padding:12px 14px;">
                                <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:600; background:<?= $badgeBg ?>; color:<?= $badgeColor ?>;">
                                    <?= esc($stLbl) ?>
                                </span>
                            </td>
                            <td style="padding:12px 14px; font-size:12px; color:#475569;">
                                <div>Narasi: <?= ! empty($p['voiceover_url']) ? '<span style="color:#059669; font-weight:600;">Ada Audio/Video</span>' : (! empty($p['narration_text']) ? 'Teks Siap Baca' : 'Belum') ?></div>
                                <div>Video Editor: <?= ! empty($p['video_url']) ? '<span style="color:#059669; font-weight:600;">Ada Render</span>' : 'Belum' ?></div>
                            </td>
                            <td style="padding:12px 14px;">
                                <div style="display:flex; gap:6px; align-items:center;">
                                    <a href="<?= site_url('gtm/video/' . (int) $p['id']) ?>" class="btn btn-primary btn-sm">Buka Workspace</a>
                                    <?php if (! empty($isLead)): ?>
                                        <form method="post" action="<?= site_url('gtm/video/delete/' . (int) $p['id']) ?>" onsubmit="return confirm('Hapus proyek video ini beserta berkas medianya?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('button[name="generate_ai"][value="render_video"]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var hint = document.getElementById('vidRenderHint');
        if (hint) hint.style.display = 'block';
    });
});
</script>
<?= $this->endSection() ?>
