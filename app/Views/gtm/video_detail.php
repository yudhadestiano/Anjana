<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<?php
$st          = (string) ($project['status'] ?? 'ide');
$voiceVal    = (string) ($project['voiceover_url'] ?? '');
$videoVal    = (string) ($project['video_url'] ?? '');
$publishVal  = (string) ($project['publish_url'] ?? '');
$resolveSrc  = static function (string $val): string {
    if ($val === '') {
        return '';
    }

    return preg_match('#^https?://#i', $val) === 1 ? $val : base_url($val);
};
$voiceSrc = $resolveSrc($voiceVal);
$videoSrc = $resolveSrc($videoVal);
?>

<div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; margin-bottom:16px;">
    <div>
        <a href="<?= site_url('gtm/video') ?>" class="btn btn-secondary btn-sm">&larr; Kembali ke Pipeline Video</a>
    </div>
    <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
        <span style="padding:6px 12px; border-radius:999px; font-size:12px; font-weight:700; background:#EFF6FF; color:#1D4ED8; border:1px solid #BFDBFE;">
            Tahap Aktif: <?= esc($statusLabels[$st] ?? $st) ?>
        </span>
        <?php if (! empty($canAutoRender)): ?>
            <form method="post" action="<?= site_url('gtm/video/render/' . (int) $project['id']) ?>" onsubmit="var b=this.querySelector('button'); if(b){b.disabled=true; b.textContent='Merender MP4 30-45 detik...';}">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary btn-sm" style="background:#EA580C !important; border-color:#EA580C !important; color:#ffffff !important;">
                    &#9658; Buat Langsung Video 30&ndash;45 Detik (MP4)
                </button>
            </form>
        <?php else: ?>
            <span style="padding:6px 12px; border-radius:999px; font-size:12px; font-weight:600; background:#FFFBEB; color:#B45309; border:1px solid #FDE68A;" title="Render MP4 otomatis membutuhkan Python, FFmpeg, dan proc_open di server">
                Auto-Render MP4: Nonaktif di Hosting Ini
            </span>
        <?php endif; ?>
        <form method="post" action="<?= site_url('gtm/video/regenerate/' . (int) $project['id']) ?>" onsubmit="return confirm('Susun ulang Ide, Script Copywriter, Naskah Narator & Checklist menggunakan AI? Isi saat ini akan ditimpa.');">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-primary btn-sm">
                Regenerate Ide / Script / Narasi (Gemini AI)
            </button>
        </form>
    </div>
</div>

<!-- Stepper 5 Role Video Marketing -->
<div class="card" style="margin-bottom:18px;">
    <div class="card-body" style="padding:12px 16px;">
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:8px;">
            <?php
            $pipelineSteps = [
                'ide'              => '1. Content Creator Ide',
                'copywriting'      => '2. Copywriter',
                'narasi'           => '3. Narator',
                'editing'          => '4. Video Editor',
                'review_publisher' => '5. Publisher (QC)',
            ];
            $orderKeys  = array_keys($pipelineSteps);
            $activeIdx  = array_search($st, $orderKeys, true);
            if ($st === 'published') {
                $activeIdx = 99;
            }
            foreach ($pipelineSteps as $idxKey => $stepName):
                $stepIdx   = array_search($idxKey, $orderKeys, true);
                $isCurrent = $st === $idxKey;
                $isDone    = is_int($activeIdx) && is_int($stepIdx) && $activeIdx > $stepIdx;
                $bg        = $isCurrent ? '#EFF6FF' : ($isDone ? '#ECFDF5' : '#F8FAFC');
                $bd        = $isCurrent ? '#3B82F6' : ($isDone ? '#10B981' : '#E2E8F0');
                $tc        = $isCurrent ? '#1D4ED8' : ($isDone ? '#047857' : '#64748B');
            ?>
                <div style="padding:8px 10px; border-radius:8px; background:<?= $bg ?>; border:1px solid <?= $bd ?>; font-size:12px; font-weight:700; color:<?= $tc ?>;">
                    <?= $isDone ? '&#10003; ' : '' ?><?= esc($stepName) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<form method="post" action="<?= site_url('gtm/video/update/' . (int) $project['id']) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <!-- Metadata Proyek & Tahap Status -->
    <div class="card" style="margin-bottom:18px;">
        <div class="card-header">
            <h3 style="margin:0;">Informasi Proyek Video &amp; Tahap Produksi</h3>
        </div>
        <div class="card-body">
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px;">
                <div style="grid-column:span 2; min-width:240px;">
                    <label class="form-label">Judul Video</label>
                    <input type="text" name="title" value="<?= esc((string) $project['title']) ?>" class="form-control" required>
                </div>
                <div style="grid-column:span 2; min-width:240px;">
                    <label class="form-label">Topik Utama</label>
                    <input type="text" name="topic" value="<?= esc((string) $project['topic']) ?>" class="form-control" required>
                </div>
                <div>
                    <label class="form-label">Target Persona</label>
                    <select name="target_persona" class="form-control">
                        <?php foreach ($personaOptions as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>" <?= $project['target_persona'] === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Jenjang</label>
                    <select name="jenjang" class="form-control">
                        <?php foreach ($jenjangOptions as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>" <?= $project['jenjang'] === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Platform</label>
                    <select name="platform" class="form-control">
                        <?php foreach ($platformOptions as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>" <?= $project['platform'] === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Durasi Target</label>
                    <select name="duration_target" class="form-control">
                        <?php foreach ($durationOptions as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>" <?= $project['duration_target'] === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Status / Tahap Role Saat Ini</label>
                    <select name="status" class="form-control">
                        <?php foreach ($statusLabels as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>" <?= $st === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(360px, 1fr)); gap:18px; margin-bottom:18px;">
        <!-- Role 1: Content Creator Ide -->
        <div class="card">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; color:#2563EB;">1. Content Creator Ide (Bahan &amp; Riset)</h3>
                <button type="submit" name="quick_action" value="copywriting" class="btn btn-outline-primary btn-sm">Lanjut ke Copywriter &rarr;</button>
            </div>
            <div class="card-body">
                <p style="font-size:12.5px; color:var(--text-muted); margin-top:0;">
                    Kumpulkan bahan masalah sekolah, sudut pandang konten, dan daftar aset/rekaman layar Anjana yang harus disiapkan.
                </p>
                <textarea name="idea_brief" rows="8" class="form-control" style="font-size:13px; line-height:1.5;"><?= esc((string) ($project['idea_brief'] ?? '')) ?></textarea>
            </div>
        </div>

        <!-- Role 2: Copywriter -->
        <div class="card">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; color:#7C3AED;">2. Copywriter (Arahan &amp; Script Video)</h3>
                <button type="submit" name="quick_action" value="narasi" class="btn btn-outline-primary btn-sm">Lanjut ke Narator &rarr;</button>
            </div>
            <div class="card-body">
                <p style="font-size:12.5px; color:var(--text-muted); margin-top:0;">
                    Arahkan video per detik: Hook 3 detik pertama, teks di layar (*on-screen text*), transisi UI, dan CTA Demo/Trial Anjana.
                </p>
                <textarea name="script_direction" rows="8" class="form-control" style="font-size:13px; line-height:1.5;"><?= esc((string) ($project['script_direction'] ?? '')) ?></textarea>
            </div>
        </div>

        <!-- Role 3: Narator -->
        <div class="card">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; color:#0D9488;">3. Narator (Ubah Teks Jadi Suara / Video)</h3>
                <button type="submit" name="quick_action" value="editing" class="btn btn-outline-primary btn-sm">Lanjut ke Video Editor &rarr;</button>
            </div>
            <div class="card-body">
                <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                    <label class="form-label" style="margin:0;">Naskah Narasi Bersih (Siap Ubah Jadi Audio/Video)</label>
                    <div style="display:flex; gap:6px;">
                        <button type="button" id="btnSpeakNarasi" class="btn btn-outline-primary btn-sm">Putar Preview Suara (TTS)</button>
                        <button type="button" id="btnStopNarasi" class="btn btn-secondary btn-sm">Stop</button>
                    </div>
                </div>
                <textarea id="narrationTextArea" name="narration_text" rows="6" class="form-control" style="font-size:13px; line-height:1.5; margin-bottom:10px;"><?= esc((string) ($project['narration_text'] ?? '')) ?></textarea>

                <label class="form-label">Tautan Audio/Video Narasi (Drive / TTS / AI Avatar)</label>
                <input type="text" name="voiceover_url" value="<?= esc($voiceVal) ?>" class="form-control" placeholder="https://... atau upload file di bawah" style="margin-bottom:8px;">

                <label class="form-label">Atau Upload File Audio / Video Narasi (.mp3 / .wav / .m4a / .mp4, maks 30MB)</label>
                <input type="file" name="voiceover_file" accept=".mp3,.wav,.m4a,.ogg,.mp4,.webm" class="form-control">

                <?php if ($voiceSrc !== '' && preg_match('/\.(mp3|wav|m4a|ogg)(\?|$)/i', $voiceSrc) === 1): ?>
                    <audio controls style="width:100%; margin-top:10px;" src="<?= esc($voiceSrc) ?>"></audio>
                <?php elseif ($voiceSrc !== '' && preg_match('/\.(mp4|webm|mov)(\?|$)/i', $voiceSrc) === 1): ?>
                    <video controls style="width:100%; max-height:220px; margin-top:10px; border-radius:8px;" src="<?= esc($voiceSrc) ?>"></video>
                <?php endif; ?>
            </div>
        </div>

        <!-- Role 4: Video Editor -->
        <div class="card">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; color:#EA580C;">4. Video Editor (Rakit &amp; Render Video)</h3>
                <button type="submit" name="quick_action" value="review_publisher" class="btn btn-outline-primary btn-sm">Kirim ke QC Publisher &rarr;</button>
            </div>
            <div class="card-body">
                <label class="form-label">Link Video Render Final (Google Drive / Loom / URL MP4)</label>
                <input type="text" name="video_url" value="<?= esc($videoVal) ?>" class="form-control" placeholder="https://... atau upload video di bawah" style="margin-bottom:8px;">

                <label class="form-label">Atau Upload Draft Video Final (.mp4 / .webm / .mov, maks 80MB)</label>
                <input type="file" name="video_file" accept=".mp4,.webm,.mov,.m4v" class="form-control" style="margin-bottom:10px;">

                <label class="form-label">Catatan Video Editor (Subtitle, Musik, B-roll, Revisi)</label>
                <textarea name="editor_notes" rows="4" class="form-control" style="font-size:13px;"><?= esc((string) ($project['editor_notes'] ?? '')) ?></textarea>

                <?php if ($videoSrc !== '' && preg_match('/\.(mp4|webm|mov|m4v)(\?|$)/i', $videoSrc) === 1): ?>
                    <video controls style="width:100%; max-height:300px; margin-top:10px; border-radius:10px; background:#0F172A;" src="<?= esc($videoSrc) ?>"></video>
                    <div style="margin-top:8px; display:flex; gap:8px;">
                        <a href="<?= esc($videoSrc) ?>" download class="btn btn-outline-primary btn-sm">Download Video MP4 &darr;</a>
                    </div>
                <?php elseif ($videoSrc !== ''): ?>
                    <div style="margin-top:10px;">
                        <a href="<?= esc($videoSrc) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">Buka Tautan Video Render &nearr;</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Role 5: Publisher -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
            <h3 style="margin:0; color:#059669;">5. Publisher (Cek Semua Konten, Caption &amp; Tayang)</h3>
            <div style="display:flex; flex-wrap:wrap; gap:8px;">
                <button type="submit" name="quick_action" value="revisi" class="btn btn-outline-danger btn-sm">
                    Kembalikan Revisi
                </button>
                <button type="submit" name="quick_action" value="published" class="btn btn-primary btn-sm">
                    Lolos QC &amp; Tandai Published
                </button>
            </div>
        </div>
        <div class="card-body">
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:14px;">
                <div>
                    <label class="form-label">Checklist QA Konten, Caption &amp; Hashtag</label>
                    <textarea name="publisher_checklist" rows="7" class="form-control" style="font-size:13px; line-height:1.5;"><?= esc((string) ($project['publisher_checklist'] ?? '')) ?></textarea>
                </div>
                <div>
                    <label class="form-label">Link Postingan Video Live (Reels / TikTok / YouTube / LinkedIn)</label>
                    <input type="text" name="publish_url" value="<?= esc($publishVal) ?>" class="form-control" placeholder="https://www.instagram.com/reel/..." style="margin-bottom:10px;">

                    <label class="form-label">Catatan Pemeriksaan / Alasan Revisi Publisher</label>
                    <textarea name="publisher_notes" rows="4" class="form-control" style="font-size:13px;" placeholder="Contoh: Audio narasi jelas, subtitle aman, CTA mengarah ke anjana.id."><?= esc((string) ($project['publisher_notes'] ?? '')) ?></textarea>

                    <?php if (! empty($project['published_at'])): ?>
                        <div style="font-size:12px; color:#047857; margin-top:8px; font-weight:600;">
                            Dipublikasikan pada: <?= esc((string) $project['published_at']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div style="margin-top:14px; display:flex; justify-content:flex-end;">
                <button type="submit" class="btn btn-primary">Simpan Seluruh Perubahan Workspace</button>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var speakBtn = document.getElementById('btnSpeakNarasi');
    var stopBtn  = document.getElementById('btnStopNarasi');
    var textEl   = document.getElementById('narrationTextArea');
    if (!speakBtn || !stopBtn || !textEl) return;

    speakBtn.addEventListener('click', function () {
        if (!('speechSynthesis' in window)) {
            alert('Browser ini belum mendukung fitur preview suara Web Speech API.');
            return;
        }
        window.speechSynthesis.cancel();
        var text = (textEl.value || '').trim();
        if (!text) return;
        var utter = new SpeechSynthesisUtterance(text);
        utter.lang = 'id-ID';
        utter.rate = 1.0;
        var voices = window.speechSynthesis.getVoices() || [];
        var idVoice = voices.find(function (v) { return (v.lang || '').toLowerCase().startsWith('id'); });
        if (idVoice) utter.voice = idVoice;
        window.speechSynthesis.speak(utter);
    });

    stopBtn.addEventListener('click', function () {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
    });
})();
</script>
<?= $this->endSection() ?>
