<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<?php
$stages       = \App\Libraries\GtmLeadService::PIPELINE_STAGES;
$activeTab    = (string) ($activeTab ?? 'outreach');
$ollamaOnline = ! empty($ollamaStatus['online']);
$modelReady   = ! empty($ollamaStatus['model_ready']);
$providerLbl  = match ($cfg['ai_provider'] ?? 'ollama') {
    'gemini' => 'Google Gemini API',
    'hybrid' => 'Hybrid (Ollama Lokal + Gemini)',
    default  => 'Ollama Lokal (' . ($cfg['ollama_model'] ?? 'qwen3:8b') . ')',
};
?>

<style>
    .wa-status-bar { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; align-items:center; }
    .wa-pill { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; font-size:12.5px; font-weight:600; }
    .wa-pill--ok { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; }
    .wa-pill--warn { background:#fffbeb; color:#b45309; border:1px solid #fde68a; }
    .wa-pill--err { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
    .wa-pill--info { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; }
    .wa-tabs { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:18px; border-bottom:1px solid #e2e8f0; padding-bottom:10px; }
    .wa-tab-btn { padding:8px 15px; border-radius:10px; font-size:13.5px; font-weight:600; text-decoration:none; color:#475569; background:#f8fafc; border:1px solid #e2e8f0; display:inline-flex; align-items:center; gap:6px; }
    .wa-tab-btn.active { background:#4f46e5; color:#ffffff; border-color:#4f46e5; }
    .wa-inbox-grid { display:grid; grid-template-columns:320px 1fr; gap:18px; align-items:start; }
    @media (max-width: 960px) { .wa-inbox-grid { grid-template-columns:1fr; } }
    .wa-contact-list { max-height:680px; overflow-y:auto; display:flex; flex-direction:column; gap:6px; }
    .wa-contact-item { display:block; padding:10px 12px; border-radius:10px; border:1px solid #e2e8f0; text-decoration:none; color:#0f172a; background:#fff; transition:all .15s; }
    .wa-contact-item:hover { border-color:#818cf8; background:#f8fafc; }
    .wa-contact-item.active { border-color:#4f46e5; background:#eef2ff; }
    .wa-thread-box { background:#f1f5f9; border-radius:12px; padding:16px; min-height:280px; max-height:420px; overflow-y:auto; display:flex; flex-direction:column; gap:10px; border:1px solid #e2e8f0; }
    .wa-bubble { max-width:82%; padding:10px 13px; border-radius:12px; font-size:13.5px; line-height:1.48; white-space:pre-wrap; word-break:break-word; }
    .wa-bubble--in { align-self:flex-start; background:#ffffff; border:1px solid #cbd5e1; color:#0f172a; border-bottom-left-radius:4px; }
    .wa-bubble--out { align-self:flex-end; background:#dcfce7; border:1px solid #86efac; color:#064e3b; border-bottom-right-radius:4px; }
    .wa-bubble--sim { background:#e0e7ff; border-color:#a5b4fc; color:#1e1b4b; }
    .wa-bubble--err { background:#fee2e2; border-color:#fca5a5; color:#7f1d1d; }
    .wa-bubble-meta { font-size:11px; color:#64748b; margin-top:5px; display:flex; justify-content:space-between; gap:10px; }
</style>

<!-- Bar Status Koneksi & Mode -->
<div class="wa-status-bar">
    <span class="wa-pill <?= ! empty($cfg['dry_run']) ? 'wa-pill--warn' : ($isLiveReady ? 'wa-pill--ok' : 'wa-pill--err') ?>">
        <i class="uil <?= ! empty($cfg['dry_run']) ? 'uil-flask' : 'uil-whatsapp' ?>"></i>
        <?php if (! empty($cfg['dry_run'])): ?>
            Mode Simulasi (Dry-Run) &mdash; Aman untuk Uji Lokal
        <?php elseif ($isLiveReady): ?>
            Meta WhatsApp Cloud API LIVE (<?= esc($cfg['api_version']) ?>)
        <?php else: ?>
            Mode Live Belum Lengkap (Isi Token &amp; Phone Number ID)
        <?php endif; ?>
    </span>

    <span class="wa-pill <?= ($cfg['ai_provider'] === 'gemini' || ($ollamaOnline && $modelReady)) ? 'wa-pill--ok' : ($ollamaOnline ? 'wa-pill--warn' : 'wa-pill--err') ?>">
        <i class="uil uil-robot"></i>
        AI Engine: <?= esc($providerLbl) ?>
        <?php if ($cfg['ai_provider'] !== 'gemini'): ?>
            &bull; <?= $ollamaOnline ? ($modelReady ? 'Ollama Online' : 'Model Belum Tersedia') : 'Ollama Offline (Pakai Fallback)' ?>
        <?php endif; ?>
    </span>

    <span class="wa-pill wa-pill--info">
        <i class="uil uil-chart-bar"></i>
        Kuota Hari Ini: <?= (int) $stats['sent_today'] ?> / <?= (int) $stats['daily_cap'] ?> pesan
    </span>
</div>

<!-- Kartu Ringkasan -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:14px; margin-bottom:18px;">
    <div class="card" style="margin-bottom:0;">
        <div class="card-body" style="padding:14px 16px;">
            <div style="font-size:12px; color:#64748b;">Lead Siap WA</div>
            <div style="font-size:24px; font-weight:700; color:#0f172a;"><?= (int) $stats['total_wa_leads'] ?></div>
            <div style="font-size:11.5px; color:#64748b;">Tersinkron dari Pipeline CRM</div>
        </div>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div class="card-body" style="padding:14px 16px;">
            <div style="font-size:12px; color:#64748b;">Terkirim Hari Ini</div>
            <div style="font-size:24px; font-weight:700; color:#059669;"><?= (int) $stats['sent_today'] ?></div>
            <div style="font-size:11.5px; color:#64748b;">Batas harian: <?= (int) $stats['daily_cap'] ?></div>
        </div>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div class="card-body" style="padding:14px 16px;">
            <div style="font-size:12px; color:#64748b;">Pesan Masuk Sekolah</div>
            <div style="font-size:24px; font-weight:700; color:#4f46e5;"><?= (int) $stats['inbound_total'] ?></div>
            <div style="font-size:11.5px; color:#64748b;">Auto-Reply 24/7 aktif</div>
        </div>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div class="card-body" style="padding:14px 16px;">
            <div style="font-size:12px; color:#64748b;">Tahap Demo / Opt-Out</div>
            <div style="font-size:24px; font-weight:700; color:#d97706;">
                <?= (int) $stats['demo_count'] ?> <span style="font-size:13px; color:#94a3b8;">/ <?= (int) $stats['opt_out_count'] ?></span>
            </div>
            <div style="font-size:11.5px; color:#64748b;">Minat Demo / Stop WA</div>
        </div>
    </div>
</div>

<!-- Tab Navigasi -->
<div class="wa-tabs">
    <a href="<?= site_url('gtm/chat?tab=outreach') ?>" class="wa-tab-btn <?= $activeTab === 'outreach' ? 'active' : '' ?>">
        <i class="uil uil-message"></i> 1. Outreach &amp; Daftar Sekolah
    </a>
    <a href="<?= site_url('gtm/chat?tab=inbox' . ($selectedLead ? '&lead_id=' . (int) $selectedLead['id'] : '')) ?>" class="wa-tab-btn <?= $activeTab === 'inbox' ? 'active' : '' ?>">
        <i class="uil uil-comments-alt"></i> 2. Inbox &amp; Simulator AI 24/7
    </a>
    <a href="<?= site_url('gtm/chat?tab=kb') ?>" class="wa-tab-btn <?= $activeTab === 'kb' ? 'active' : '' ?>">
        <i class="uil uil-book-alt"></i> 3. Knowledge Base Anjana
    </a>
    <a href="<?= site_url('gtm/chat?tab=settings') ?>" class="wa-tab-btn <?= $activeTab === 'settings' ? 'active' : '' ?>">
        <i class="uil uil-setting"></i> 4. Pengaturan Meta API &amp; AI
    </a>
</div>

<!-- ===================================================================== -->
<!-- TAB 1: OUTREACH & DAFTAR SEKOLAH                                      -->
<!-- ===================================================================== -->
<?php if ($activeTab === 'outreach'): ?>
    <div class="card">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <h3>Daftar Lead Sekolah Siap Outreach WhatsApp</h3>
            <form method="get" action="<?= site_url('gtm/chat') ?>" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                <input type="hidden" name="tab" value="outreach">
                <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control" style="width:200px;" placeholder="Cari sekolah / kota / WA...">
                <select name="stage" class="form-control" style="width:165px;">
                    <option value="">Semua Stage</option>
                    <?php foreach ($stages as $sk => $sl): ?>
                        <option value="<?= esc($sk) ?>" <?= $filters['stage'] === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="only_wa" class="form-control" style="width:155px;">
                    <option value="1" <?= $filters['only_wa'] === '1' ? 'selected' : '' ?>>Hanya yang ada WA</option>
                    <option value="0" <?= $filters['only_wa'] === '0' ? 'selected' : '' ?>>Tampilkan Semua</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="<?= site_url('gtm/chat?tab=outreach') ?>" class="btn btn-secondary btn-sm">Reset</a>
            </form>
        </div>

        <div class="card-body">
            <form method="post" action="<?= site_url('gtm/chat/batch-outreach') ?>" onsubmit="return confirm('Kirim Batch Outreach WA ke sekolah yang dicentang?');">
                <?= csrf_field() ?>
                <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-bottom:14px; padding:12px; background:#f8fafc; border-radius:10px; border:1px solid #e2e8f0;">
                    <strong style="font-size:13px;">Aksi Batch AI Outreach (maks 15 sekolah/klik):</strong>
                    <select name="kind" class="form-control" style="width:200px;">
                        <option value="intro">Perkenalan Pertama (Intro AI)</option>
                        <option value="followup">Follow-Up Sopan (AI)</option>
                    </select>
                    <select name="send_mode" class="form-control" style="width:210px;">
                        <option value="text">Teks AI Personal (24h / Simulasi)</option>
                        <option value="template">Template Meta Resmi (<?= esc($cfg['default_template']) ?>)</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm" style="background:#059669; border-color:#059669;">
                        <i class="uil uil-whatsapp"></i> Kirim ke Sekolah Terpilih
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                        <tr>
                            <th style="width:36px;"><input type="checkbox" id="checkAllWaLeads" title="Pilih semua"></th>
                            <th>Sekolah &amp; Wilayah</th>
                            <th>Kontak &amp; Nomor WA</th>
                            <th>Stage CRM</th>
                            <th>Status WA AI</th>
                            <th>Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($leads === []): ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding:28px; color:#64748b;">
                                    Belum ada lead sekolah dengan nomor WhatsApp. Tambah lead di <a href="<?= site_url('gtm/dashboard') ?>">Pipeline Sales CRM</a> atau tarik dari <a href="<?= site_url('gtm/prospek') ?>">Prospek Prioritas</a>.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($leads as $ld): ?>
                                <?php
                                $lid      = (int) $ld['id'];
                                $normWa   = \App\Libraries\GtmWhatsappService::normalizePhone((string) ($ld['telepon_wa'] ?? ''));
                                $isOptOut = (int) ($ld['wa_opt_out'] ?? 0) === 1;
                                $autoOn   = (int) ($ld['wa_auto_reply'] ?? 1) === 1;
                                $lastMsg  = $lastMessageByLead[$lid] ?? null;
                                ?>
                                <tr>
                                    <td>
                                        <input
                                            type="checkbox"
                                            name="lead_ids[]"
                                            value="<?= $lid ?>"
                                            class="js-wa-lead-check"
                                            <?= ($normWa === '' || $isOptOut) ? 'disabled' : '' ?>
                                        >
                                    </td>
                                    <td>
                                        <strong><?= esc($ld['nama_sekolah']) ?></strong><br>
                                        <small style="color:#64748b;">
                                            <?= esc($ld['jenjang']) ?> &bull; <?= esc($ld['kota'] ?: '-') ?> &bull; Skor <?= (int) $ld['skor'] ?>
                                        </small>
                                        <?php if ($lastMsg): ?>
                                            <div style="font-size:11.5px; color:#475569; margin-top:4px;">
                                                <em><?= $lastMsg['direction'] === 'inbound' ? 'Sekolah:' : 'Anjana:' ?></em>
                                                <?= esc(mb_strimwidth((string) $lastMsg['body'], 0, 70, '...')) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:12.5px;">
                                        <strong><?= esc($ld['nama_kontak'] ?: '-') ?></strong>
                                        <span class="badge badge-info" style="font-size:10.5px;"><?= esc($ld['persona'] ?: 'UMUM') ?></span><br>
                                        <small style="color:#475569;">
                                            <?= $normWa !== '' ? esc('+' . $normWa) : '<span style="color:#dc2626;">Belum ada WA valid</span>' ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary"><?= esc($stages[$ld['pipeline_stage']] ?? $ld['pipeline_stage']) ?></span><br>
                                        <small style="color:#64748b;">Pesan: <?= (int) ($msgCountByLead[$lid] ?? 0) ?></small>
                                    </td>
                                    <td>
                                        <?php if ($isOptOut): ?>
                                            <span class="badge badge-danger">Opt-Out (Stop)</span>
                                        <?php elseif ($autoOn): ?>
                                            <span class="badge badge-success">AI Auto-Reply 24/7</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Human Takeover</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                            <a href="<?= site_url('gtm/chat?tab=inbox&lead_id=' . $lid) ?>" class="btn btn-primary btn-sm">
                                                <i class="uil uil-comment-dots"></i> Buka Chat
                                            </a>
                                            <a href="<?= site_url('gtm/leads/' . $lid) ?>" class="btn btn-secondary btn-sm">CRM</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>

<!-- ===================================================================== -->
<!-- TAB 2: INBOX & SIMULATOR AI 24/7                                      -->
<!-- ===================================================================== -->
<?php elseif ($activeTab === 'inbox'): ?>
    <div class="wa-inbox-grid">
        <!-- Kolom Kiri: Daftar Percakapan -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <h3 style="font-size:15px;">Percakapan Sekolah (<?= count($leads) ?>)</h3>
            </div>
            <div class="card-body" style="padding:12px;">
                <form method="get" action="<?= site_url('gtm/chat') ?>" style="display:flex; gap:6px; margin-bottom:10px;">
                    <input type="hidden" name="tab" value="inbox">
                    <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control" style="font-size:12.5px;" placeholder="Cari sekolah...">
                    <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
                </form>

                <div class="wa-contact-list">
                    <?php if ($leads === []): ?>
                        <div style="font-size:12.5px; color:#64748b; padding:12px; text-align:center;">
                            Belum ada kontak sekolah ber-WA.
                        </div>
                    <?php else: ?>
                        <?php foreach ($leads as $ld): ?>
                            <?php
                            $lid      = (int) $ld['id'];
                            $isActive = $selectedLead && (int) $selectedLead['id'] === $lid;
                            $lastMsg  = $lastMessageByLead[$lid] ?? null;
                            ?>
                            <a href="<?= site_url('gtm/chat?tab=inbox&lead_id=' . $lid) ?>" class="wa-contact-item <?= $isActive ? 'active' : '' ?>">
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:6px;">
                                    <strong style="font-size:13px;"><?= esc($ld['nama_sekolah']) ?></strong>
                                    <?php if (! empty($msgCountByLead[$lid])): ?>
                                        <span class="badge badge-primary" style="font-size:10px;"><?= (int) $msgCountByLead[$lid] ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:11.5px; color:#64748b; margin-top:2px;">
                                    <?= esc($ld['telepon_wa'] ?: '-') ?> &bull; <?= esc($stages[$ld['pipeline_stage']] ?? $ld['pipeline_stage']) ?>
                                </div>
                                <?php if ($lastMsg): ?>
                                    <div style="font-size:11.5px; color:#334155; margin-top:4px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?= $lastMsg['direction'] === 'inbound' ? '⬅ ' : '➡ ' ?><?= esc((string) $lastMsg['body']) ?>
                                    </div>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Ruang Obrolan & Simulator -->
        <div class="card" style="margin-bottom:0;">
            <?php if (! $selectedLead): ?>
                <div class="card-body" style="padding:36px; text-align:center; color:#64748b;">
                    Pilih salah satu sekolah di sebelah kiri atau tambahkan prospek baru di <a href="<?= site_url('gtm/dashboard') ?>">Pipeline Sales CRM</a>.
                </div>
            <?php else: ?>
                <?php
                $selId     = (int) $selectedLead['id'];
                $selAutoOn = (int) ($selectedLead['wa_auto_reply'] ?? 1) === 1;
                $selOptOut = (int) ($selectedLead['wa_opt_out'] ?? 0) === 1;
                $selNormWa = \App\Libraries\GtmWhatsappService::normalizePhone((string) ($selectedLead['telepon_wa'] ?? ''));
                ?>
                <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <div>
                        <h3 style="margin-bottom:2px;"><?= esc($selectedLead['nama_sekolah']) ?></h3>
                        <small style="color:#64748b;">
                            <?= esc($selectedLead['jenjang']) ?> &bull;
                            PIC: <?= esc($selectedLead['nama_kontak'] ?: '-') ?> (<?= esc($selectedLead['persona'] ?: 'UMUM') ?>) &bull;
                            WA: <strong><?= $selNormWa !== '' ? esc('+' . $selNormWa) : 'Belum valid' ?></strong>
                        </small>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <span class="badge badge-primary"><?= esc($stages[$selectedLead['pipeline_stage']] ?? $selectedLead['pipeline_stage']) ?></span>
                        <form method="post" action="<?= site_url('gtm/chat/toggle-auto/' . $selId) ?>">
                            <?= csrf_field() ?>
                            <?php if ($selOptOut): ?>
                                <input type="hidden" name="clear_opt_out" value="1">
                                <button type="submit" class="btn btn-warning btn-sm">Aktifkan Kembali (Reset Opt-Out)</button>
                            <?php elseif ($selAutoOn): ?>
                                <button type="submit" class="btn btn-secondary btn-sm">
                                    <i class="uil uil-pause"></i> Jeda AI (Human Takeover)
                                </button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="uil uil-play"></i> Aktifkan AI Auto-Reply
                                </button>
                            <?php endif; ?>
                        </form>
                        <a href="<?= site_url('gtm/leads/' . $selId) ?>" class="btn btn-secondary btn-sm">Detail CRM</a>
                    </div>
                </div>

                <div class="card-body">
                    <?php if ($selOptOut): ?>
                        <div class="alert alert-danger" style="margin-bottom:14px;">
                            Sekolah ini berstatus <strong>Opt-Out</strong> (meminta tidak dihubungi lagi). Pengiriman otomatis diblokir demi kepatuhan anti-spam.
                        </div>
                    <?php elseif (! $selAutoOn): ?>
                        <div class="alert alert-warning" style="margin-bottom:14px;">
                            Mode <strong>Human Takeover</strong> aktif: pesan masuk dari sekolah tetap dicatat, namun AI tidak akan membalas otomatis sampai Anda mengaktifkannya kembali.
                        </div>
                    <?php endif; ?>

                    <!-- Riwayat Bubble Chat -->
                    <div class="wa-thread-box" id="waThreadBox">
                        <?php if ($messages === []): ?>
                            <div style="text-align:center; color:#64748b; margin:auto; font-size:13px;">
                                Belum ada riwayat chat WhatsApp dengan sekolah ini.<br>
                                Klik <strong>Buat Draf Intro (AI)</strong> di bawah atau coba <strong>Simulator Pesan Masuk</strong>!
                            </div>
                        <?php else: ?>
                            <?php foreach ($messages as $m): ?>
                                <?php
                                $isIn  = ($m['direction'] ?? '') === 'inbound';
                                $isSim = ($m['delivery_status'] ?? '') === 'simulated';
                                $isErr = ($m['delivery_status'] ?? '') === 'failed';
                                $cls   = $isIn ? 'wa-bubble--in' : ('wa-bubble--out' . ($isErr ? ' wa-bubble--err' : ($isSim ? ' wa-bubble--sim' : '')));
                                $who   = match ($m['sender_type'] ?? 'ai') {
                                    'school'   => 'Sekolah',
                                    'human'    => 'Sales Manual',
                                    'template' => 'Template Meta',
                                    default    => 'AI Anjana' . (! empty($m['ai_source']) ? ' · ' . $m['ai_source'] : ''),
                                };
                                ?>
                                <div class="wa-bubble <?= $cls ?>">
                                    <div><?= nl2br(esc((string) $m['body'])) ?></div>
                                    <?php if (! empty($m['error_detail'])): ?>
                                        <div style="font-size:11px; color:#b91c1c; margin-top:4px;">Error: <?= esc((string) $m['error_detail']) ?></div>
                                    <?php endif; ?>
                                    <div class="wa-bubble-meta">
                                        <span><?= esc($who) ?> &bull; <?= esc((string) ($m['delivery_status'] ?? '')) ?></span>
                                        <span><?= esc((string) ($m['created_at'] ?? '')) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Composer Kirim Pesan & Generator Draf AI -->
                    <form method="post" action="<?= site_url('gtm/chat/send/' . $selId) ?>" style="margin-top:16px;" id="waSendForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="sender_type" id="waSenderType" value="human">
                        <input type="hidden" name="ai_source" id="waAiSource" value="human">

                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
                            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                <button type="button" class="btn btn-primary btn-sm js-ai-draft" data-kind="intro" data-lead-id="<?= $selId ?>">
                                    <i class="uil uil-bolt"></i> Buat Draf Intro (AI)
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm js-ai-draft" data-kind="followup" data-lead-id="<?= $selId ?>">
                                    <i class="uil uil-redo"></i> Buat Draf Follow-Up (AI)
                                </button>
                                <span id="aiDraftStatus" style="font-size:12px; color:#64748b; align-self:center;"></span>
                            </div>

                            <div style="display:flex; gap:10px; align-items:center; font-size:12.5px;">
                                <label style="margin:0; cursor:pointer;">
                                    <input type="radio" name="send_mode" value="text" checked> Teks Bebas
                                </label>
                                <label style="margin:0; cursor:pointer;">
                                    <input type="radio" name="send_mode" value="template"> Template Meta (<?= esc($cfg['default_template']) ?>)
                                </label>
                            </div>
                        </div>

                        <textarea
                            name="message"
                            id="waMessageInput"
                            rows="4"
                            class="form-control"
                            placeholder="Tulis balasan manual atau klik tombol Buat Draf (AI) di atas..."
                            <?= $selOptOut ? 'disabled' : '' ?>
                        ></textarea>

                        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:8px; flex-wrap:wrap; gap:8px;">
                            <small style="color:#64748b;">
                                <?= ! empty($cfg['dry_run']) ? 'Mode Simulasi aktif: pesan dicatat di Inbox & Timeline CRM tanpa memotong kuota Meta.' : 'Mode LIVE aktif: pesan dikirim langsung via Meta WhatsApp Cloud API.' ?>
                            </small>
                            <button type="submit" class="btn btn-primary btn-sm" style="background:#059669; border-color:#059669;" <?= ($selOptOut || $selNormWa === '') ? 'disabled' : '' ?>>
                                <i class="uil uil-message"></i> Kirim Pesan WA
                            </button>
                        </div>
                    </form>

                    <!-- Simulator Pesan Masuk dari Sekolah (Uji Lokal 24/7) -->
                    <div style="margin-top:18px; padding:14px; border-radius:12px; background:#eff6ff; border:1px solid #bfdbfe;">
                        <div style="font-size:13.5px; font-weight:700; color:#1e3a8a; margin-bottom:6px;">
                            <i class="uil uil-flask"></i> Simulator Pesan Masuk Sekolah (Uji AI Auto-Reply 24/7 di Lokal)
                        </div>
                        <p style="font-size:12px; color:#334155; margin-bottom:8px;">
                            Uji langsung bagaimana AI Lokal (<?= esc($providerLbl) ?>) menjawab pertanyaan sekolah, mendeteksi minat demo, atau menangani opt-out tanpa perlu menunggu webhook Meta.
                        </p>
                        <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                            <button type="button" class="btn btn-secondary btn-sm js-sim-preset" style="font-size:11.5px;" data-text="Halo, berapa biaya langganan Anjana untuk sekolah dengan 400 siswa?">
                                Tanya Harga
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm js-sim-preset" style="font-size:11.5px;" data-text="Menarik nih, boleh jadwalkan demo Zoom 15 menit besok jam 10 pagi?">
                                Minta Jadwal Demo
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm js-sim-preset" style="font-size:11.5px;" data-text="Bisa kirim surat penawaran resmi dan negosiasi harga untuk yayasan kami?">
                                Negosiasi / Proposal
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm js-sim-preset" style="font-size:11.5px;" data-text="Maaf jangan hubungi nomor ini lagi ya, stop.">
                                Uji Opt-Out (Stop)
                            </button>
                        </div>
                        <form method="post" action="<?= site_url('gtm/chat/simulate-inbound/' . $selId) ?>" style="display:flex; gap:8px;">
                            <?= csrf_field() ?>
                            <input
                                type="text"
                                name="incoming_text"
                                id="simIncomingInput"
                                class="form-control"
                                placeholder="Ketik contoh balasan dari pihak sekolah..."
                                required
                            >
                            <button type="submit" class="btn btn-primary btn-sm" style="white-space:nowrap;">
                                Jalankan Simulasi AI
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

<!-- ===================================================================== -->
<!-- TAB 3: KNOWLEDGE BASE ANJANA                                          -->
<!-- ===================================================================== -->
<?php elseif ($activeTab === 'kb'): ?>
    <div class="card">
        <div class="card-header">
            <h3>Knowledge Base Produk Anjana (Referensi Utama AI)</h3>
        </div>
        <div class="card-body">
            <p style="font-size:13px; color:#475569; margin-bottom:12px;">
                Seluruh informasi di bawah ini dibaca langsung oleh AI (Ollama Lokal / Gemini) setiap kali menyusun draf outreach maupun membalas pertanyaan sekolah secara otomatis 24/7.
            </p>
            <form method="post" action="<?= site_url('gtm/chat/kb') ?>">
                <?= csrf_field() ?>
                <textarea
                    name="knowledge_base"
                    rows="18"
                    class="form-control"
                    style="font-family:Consolas, monospace; font-size:13px;"
                    <?= empty($isLead) ? 'readonly' : '' ?>
                ><?= esc((string) ($cfg['knowledge_base'] ?? '')) ?></textarea>

                <div style="margin-top:12px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <?php if (empty($isLead)): ?>
                        <small style="color:#b45309;">Anda masuk sebagai Sales. Hanya akun <strong>GTM_LEAD</strong> yang dapat menyimpan perubahan Knowledge Base global.</small>
                    <?php else: ?>
                        <small style="color:#64748b;">Perubahan langsung aktif untuk semua draf dan balasan otomatis berikutnya.</small>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Knowledge Base</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

<!-- ===================================================================== -->
<!-- TAB 4: PENGATURAN META CLOUD API & AI ENGINE                          -->
<!-- ===================================================================== -->
<?php else: ?>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(360px, 1fr)); gap:18px;">
        <div class="card">
            <div class="card-header">
                <h3>Pengaturan AI Engine &amp; Meta WhatsApp Cloud API</h3>
            </div>
            <div class="card-body">
                <?php if (empty($isLead)): ?>
                    <div class="alert alert-warning" style="margin-bottom:14px;">
                        Anda masuk sebagai Sales. Hanya akun <strong>GTM_LEAD</strong> yang dapat mengubah kredensial API dan AI Engine.
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= site_url('gtm/chat/settings') ?>">
                    <?= csrf_field() ?>
                    <fieldset <?= empty($isLead) ? 'disabled' : '' ?>>
                        <div style="margin-bottom:12px; padding:10px 12px; border-radius:10px; background:#fffbeb; border:1px solid #fde68a;">
                            <label style="display:flex; align-items:center; gap:8px; margin:0; font-weight:600; cursor:pointer;">
                                <input type="checkbox" name="dry_run" value="1" <?= ! empty($cfg['dry_run']) ? 'checked' : '' ?>>
                                Aktifkan Mode Simulasi (Dry-Run) &mdash; Disarankan saat uji coba lokal
                            </label>
                            <small style="color:#92400e; display:block; margin-top:4px;">
                                Jika dicentang, pesan tetap digenerate oleh AI dan tersimpan di riwayat Inbox &amp; CRM tanpa mengirim request ke server Meta.
                            </small>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:12px;">
                            <div>
                                <label class="form-label">Mesin AI (Provider)</label>
                                <select name="ai_provider" class="form-control">
                                    <option value="ollama" <?= ($cfg['ai_provider'] ?? '') === 'ollama' ? 'selected' : '' ?>>Ollama Lokal (Gratis &amp; Privat di RTX 3060)</option>
                                    <option value="hybrid" <?= ($cfg['ai_provider'] ?? '') === 'hybrid' ? 'selected' : '' ?>>Hybrid (Ollama Lokal &rarr; Fallback Gemini)</option>
                                    <option value="gemini" <?= ($cfg['ai_provider'] ?? '') === 'gemini' ? 'selected' : '' ?>>Google Gemini API (Siap untuk cPanel)</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Batas Harian Outbound (Anti-Spam)</label>
                                <input type="number" name="daily_cap" min="1" max="1000" value="<?= (int) ($cfg['daily_cap'] ?? 80) ?>" class="form-control">
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:2fr 1fr; gap:10px; margin-bottom:12px;">
                            <div>
                                <label class="form-label">URL Server Ollama Lokal</label>
                                <input type="text" name="ollama_url" value="<?= esc((string) ($cfg['ollama_url'] ?? 'http://127.0.0.1:11434')) ?>" class="form-control">
                            </div>
                            <div>
                                <label class="form-label">Model Ollama</label>
                                <input type="text" name="ollama_model" value="<?= esc((string) ($cfg['ollama_model'] ?? 'qwen3:8b')) ?>" class="form-control" list="ollamaModelsList">
                                <datalist id="ollamaModelsList">
                                    <?php foreach (($ollamaStatus['models'] ?? []) as $mod): ?>
                                        <option value="<?= esc($mod) ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>

                        <hr style="margin:14px 0;">
                        <h4 style="font-size:14px; margin-bottom:10px;">Kredensial Meta WhatsApp Business Cloud API</h4>

                        <div style="display:grid; grid-template-columns:2fr 1fr; gap:10px; margin-bottom:10px;">
                            <div>
                                <label class="form-label">Phone Number ID</label>
                                <input type="text" name="phone_number_id" value="<?= esc((string) ($cfg['phone_number_id'] ?? '')) ?>" class="form-control" placeholder="Contoh: 109876543210987">
                            </div>
                            <div>
                                <label class="form-label">Versi Graph API</label>
                                <input type="text" name="api_version" value="<?= esc((string) ($cfg['api_version'] ?? 'v21.0')) ?>" class="form-control">
                            </div>
                        </div>

                        <div style="margin-bottom:10px;">
                            <label class="form-label">
                                Meta Permanent Access Token
                                <?php if (! empty($cfg['access_token'])): ?>
                                    <span class="badge badge-success" style="margin-left:4px;">Sudah Tersimpan</span>
                                <?php endif; ?>
                            </label>
                            <input type="password" name="access_token" class="form-control" placeholder="Kosongkan jika tidak ingin mengganti token tersimpan">
                            <?php if (! empty($cfg['access_token'])): ?>
                                <label style="font-size:12px; color:#64748b; margin-top:4px; display:inline-flex; gap:5px; align-items:center;">
                                    <input type="checkbox" name="clear_access_token" value="1"> Hapus token tersimpan
                                </label>
                            <?php endif; ?>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:10px;">
                            <div>
                                <label class="form-label">Webhook Verify Token</label>
                                <input type="text" name="verify_token" value="<?= esc((string) ($cfg['verify_token'] ?? 'anjana_verify_2026')) ?>" class="form-control">
                            </div>
                            <div>
                                <label class="form-label">
                                    Meta App Secret (HMAC-SHA256)
                                    <?php if (! empty($cfg['app_secret'])): ?>
                                        <span class="badge badge-success">Tersimpan</span>
                                    <?php endif; ?>
                                </label>
                                <input type="password" name="app_secret" class="form-control" placeholder="Opsional saat lokal">
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:2fr 1fr; gap:10px; margin-bottom:10px;">
                            <div>
                                <label class="form-label">Nama Template Meta Default (Cold Outreach)</label>
                                <input type="text" name="default_template" value="<?= esc((string) ($cfg['default_template'] ?? 'anjana_school_intro')) ?>" class="form-control">
                            </div>
                            <div>
                                <label class="form-label">Kode Bahasa</label>
                                <input type="text" name="default_template_lang" value="<?= esc((string) ($cfg['default_template_lang'] ?? 'id')) ?>" class="form-control">
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:12px;">
                            <div>
                                <label class="form-label">Nama Pengirim / Persona</label>
                                <input type="text" name="sales_name" value="<?= esc((string) ($cfg['sales_name'] ?? 'Tim Partnership Anjana')) ?>" class="form-control">
                            </div>
                            <div>
                                <label class="form-label">URL Daftar Trial / Demo</label>
                                <input type="text" name="demo_url" value="<?= esc((string) ($cfg['demo_url'] ?? 'https://anjana.id/daftar-sekolah?plan=trial')) ?>" class="form-control">
                            </div>
                        </div>

                        <div style="margin-bottom:14px;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px;">
                                <input type="checkbox" name="notify_telegram" value="1" <?= ! empty($cfg['notify_telegram']) ? 'checked' : '' ?>>
                                Kirim alert real-time ke Telegram Owner saat sekolah minta Demo atau perlu Follow-Up Sales
                            </label>
                        </div>

                        <?php if (! empty($isLead)): ?>
                            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
                        <?php endif; ?>
                    </fieldset>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Panduan Integrasi Webhook Meta Cloud API</h3>
            </div>
            <div class="card-body" style="font-size:13px; line-height:1.6; color:#334155;">
                <div style="padding:12px; background:#f8fafc; border-radius:10px; border:1px solid #e2e8f0; margin-bottom:14px;">
                    <div style="font-size:11.5px; color:#64748b; font-weight:600;">Webhook Callback URL</div>
                    <code style="font-size:12.5px; word-break:break-all;"><?= esc($webhookUrl) ?></code>
                    <div style="font-size:11.5px; color:#64748b; font-weight:600; margin-top:8px;">Verify Token Aktif</div>
                    <code style="font-size:12.5px;"><?= esc((string) ($cfg['verify_token'] ?? 'anjana_verify_2026')) ?></code>
                </div>

                <ol style="padding-left:18px; margin-bottom:14px;">
                    <li>Untuk uji coba di komputer lokal (XAMPP) tanpa menyentuh server produksi, cukup aktifkan <strong>Mode Simulasi (Dry-Run)</strong> dan gunakan <strong>Simulator Pesan Masuk</strong> pada Tab 2.</li>
                    <li>Jika ingin menguji webhook Meta langsung ke XAMPP lokal, jalankan Cloudflare Tunnel:<br>
                        <code>cloudflared tunnel --url http://localhost</code><br>
                        lalu tempel <code>https://&lt;subdomain&gt;.trycloudflare.com/anjana/webhook/whatsapp</code> di Meta Developer Console &rarr; WhatsApp &rarr; Configuration &rarr; Webhook, dan subscribe field <code>messages</code>.
                    </li>
                    <li>Saat nanti siap deploy ke produksi cPanel (<code>https://anjana.id</code>), cukup ganti <strong>AI Provider</strong> ke <code>Google Gemini API</code> (menggunakan <code>GEMINI_API_KEY</code> yang sudah ada di <code>.env</code>) dan arahkan Webhook Meta ke <code>https://anjana.id/webhook/whatsapp</code>.</li>
                </ol>

                <div style="padding:10px 12px; background:#ecfdf5; border:1px solid #a7f3d0; border-radius:10px; font-size:12.5px; color:#065f46;">
                    <strong>Status Ollama Lokal Terdeteksi:</strong><br>
                    <?php if ($ollamaOnline): ?>
                        Online di <code><?= esc((string) $cfg['ollama_url']) ?></code>.
                        Model tersedia: <code><?= esc(implode(', ', $ollamaStatus['models'] ?: ['-'])) ?></code>.
                    <?php else: ?>
                        Tidak terjangkau di <code><?= esc((string) $cfg['ollama_url']) ?></code> (<?= esc((string) ($ollamaStatus['error'] ?? 'offline')) ?>). Pastikan aplikasi Ollama berjalan atau gunakan provider Gemini/Hybrid.
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
(function () {
    const checkAll = document.getElementById('checkAllWaLeads');
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            document.querySelectorAll('.js-wa-lead-check:not(:disabled)').forEach(function (el) {
                el.checked = checkAll.checked;
            });
        });
    }

    const threadBox = document.getElementById('waThreadBox');
    if (threadBox) {
        threadBox.scrollTop = threadBox.scrollHeight;
    }

    document.querySelectorAll('.js-sim-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById('simIncomingInput');
            if (input) {
                input.value = btn.getAttribute('data-text') || '';
                input.focus();
            }
        });
    });

    const csrfName = <?= json_encode(csrf_token()) ?>;
    let csrfHash   = <?= json_encode(csrf_hash()) ?>;

    function syncCsrfInputs(newHash) {
        if (!newHash) return;
        csrfHash = newHash;
        document.querySelectorAll('input[name="' + csrfName + '"]').forEach(function (inp) {
            inp.value = newHash;
        });
    }

    document.querySelectorAll('.js-ai-draft').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const leadId   = btn.getAttribute('data-lead-id');
            const kind     = btn.getAttribute('data-kind') || 'intro';
            const statusEl = document.getElementById('aiDraftStatus');
            const msgInput = document.getElementById('waMessageInput');
            const senderIn = document.getElementById('waSenderType');
            const sourceIn = document.getElementById('waAiSource');

            if (!leadId || !msgInput) return;
            btn.disabled = true;
            if (statusEl) statusEl.textContent = 'Sedang menyusun draf AI...';

            try {
                const fd = new FormData();
                fd.append('kind', kind);
                fd.append(csrfName, csrfHash);

                const resp = await fetch('<?= site_url('gtm/chat/draft') ?>/' + encodeURIComponent(leadId), {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await resp.json();
                if (data.csrf_hash) {
                    syncCsrfInputs(data.csrf_hash);
                }
                if (data.ok && data.message) {
                    msgInput.value = data.message;
                    if (senderIn) senderIn.value = 'ai';
                    if (sourceIn) sourceIn.value = data.source || 'ai';
                    if (statusEl) {
                        statusEl.textContent = 'Selesai (' + (data.source || 'ai') + ' · ' + (data.model || '') + ')' + (data.error ? ' — ' + data.error : '');
                    }
                } else if (statusEl) {
                    statusEl.textContent = 'Gagal: ' + (data.error || 'Respons tidak valid');
                }
            } catch (err) {
                if (statusEl) statusEl.textContent = 'Error jaringan: ' + err.message;
            } finally {
                btn.disabled = false;
            }
        });
    });
})();
</script>
<?= $this->endSection() ?>
