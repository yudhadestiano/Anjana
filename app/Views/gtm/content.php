<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<?php
$source = (string) ($pack['source'] ?? 'template');
$isAi   = $source === 'gemini';
?>

<div class="card" style="margin-bottom:18px;">
    <div class="card-header" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
        <div>
            <h3 style="margin:0;">Generator Paket Konten GTM &mdash; Gemini AI</h3>
            <span style="font-size:12.5px; color:var(--text-muted);">
                Susun draf LinkedIn, Email Newsletter, dan Checklist Prospek sesuai target persona sekolah Indonesia.
            </span>
        </div>
        <?php if ($geminiConfigured): ?>
            <span style="display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; font-size:12px; font-weight:600; background:#ECFDF5; color:#047857; border:1px solid #A7F3D0;">
                &#9679; Gemini API Terhubung (<?= esc($geminiModel) ?>)
            </span>
        <?php else: ?>
            <span style="display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; font-size:12px; font-weight:600; background:#FFFBEB; color:#B45309; border:1px solid #FDE68A;">
                &#9679; Mode Template Standar (GEMINI_API_KEY belum diisi)
            </span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (! $geminiConfigured): ?>
            <div style="margin-bottom:14px; padding:12px 14px; border-radius:10px; background:#F8FAFC; border:1px solid #CBD5E1; font-size:13px; color:#334155;">
                <strong>Cara menghubungkan akun Google / Gemini Anda:</strong>
                Ambil API Key dari <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">Google AI Studio</a> atau Google Cloud Console project <code>anjana</code> (aktifkan <em>Generative Language API</em>), lalu isi baris <code>GEMINI_API_KEY = 'AIzaSy...'</code> di file <code>.env</code> aplikasi. Sebelum API key diisi, tombol generate otomatis memakai template standar GTM.
            </div>
        <?php endif; ?>

        <?php if (! empty($pack['error'])): ?>
            <div style="margin-bottom:14px; padding:11px 14px; border-radius:10px; background:#FEF2F2; border:1px solid #FECACA; font-size:13px; color:#B91C1C;">
                <?= esc((string) $pack['error']) ?>
            </div>
        <?php endif; ?>

        <form id="gtmContentAiForm" method="post" action="<?= site_url('gtm/konten/generate') ?>">
            <?= csrf_field() ?>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px; margin-bottom:12px;">
                <div style="grid-column:span 2; min-width:240px;">
                    <label class="form-label" for="cntTopicInput">Topik Utama Konten</label>
                    <input id="cntTopicInput" type="text" name="topic" value="<?= esc($topic) ?>" class="form-control" placeholder="Contoh: Kesiapan PPDB & Penagihan Uang Pangkal 2026/2027" required>
                </div>
                <div>
                    <label class="form-label" for="cntPersonaSelect">Target Persona</label>
                    <select id="cntPersonaSelect" name="persona" class="form-control">
                        <?php foreach ($personaOptions as $key => $label): ?>
                            <option value="<?= esc($key) ?>" <?= $persona === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="cntJenjangSelect">Jenjang Sekolah</label>
                    <select id="cntJenjangSelect" name="jenjang" class="form-control">
                        <?php foreach ($jenjangOptions as $key => $label): ?>
                            <option value="<?= esc($key) ?>" <?= $jenjang === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="cntToneSelect">Gaya Bahasa</label>
                    <select id="cntToneSelect" name="tone" class="form-control">
                        <?php foreach ($toneOptions as $key => $label): ?>
                            <option value="<?= esc($key) ?>" <?= $tone === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:14px;">
                <label class="form-label" for="cntNotesInput">Konteks / Catatan Tambahan (Opsional)</label>
                <input id="cntNotesInput" type="text" name="notes" value="<?= esc($notes) ?>" class="form-control" placeholder="Contoh: Fokus sekolah di Bekasi yang masih rekap SPP bulanan pakai Excel terpisah">
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                <button id="btnGenerateGemini" type="submit" class="btn btn-primary btn-sm">
                    Generate dengan Gemini AI
                </button>
                <a href="<?= site_url('gtm/konten') . '?topic=' . urlencode($topic) ?>" class="btn btn-secondary btn-sm">
                    Reset ke Template Standar
                </a>
                <span style="font-size:12px; color:var(--text-muted); margin-left:auto;">
                    Sumber saat ini:
                    <strong><?= $isAi ? 'Gemini AI (' . esc((string) ($pack['model'] ?? $geminiModel)) . ')' : ($source === 'fallback' ? 'Fallback Template Standar' : 'Template Standar') ?></strong>
                </span>
            </div>
        </form>
    </div>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:18px;">
    <?php
    $blocks = [
        ['id' => 'cntLinkedin',   'title' => '1. LinkedIn / Post Edukasi Yayasan', 'rows' => 11, 'val' => $pack['linkedin']],
        ['id' => 'cntNewsletter', 'title' => '2. Ringkasan Email Newsletter',       'rows' => 11, 'val' => $pack['newsletter']],
        ['id' => 'cntChecklist',  'title' => '3. Checklist Singkat Calon Prospek',  'rows' => 8,  'val' => $pack['checklist']],
    ];
    ?>
    <?php foreach ($blocks as $b): ?>
        <div class="card">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3><?= esc($b['title']) ?></h3>
                <button type="button" class="btn btn-outline-primary btn-sm copy-cnt-btn" data-target="<?= esc($b['id']) ?>">Salin</button>
            </div>
            <div class="card-body">
                <textarea id="<?= esc($b['id']) ?>" rows="<?= (int) $b['rows'] ?>" class="form-control" style="font-size:13px; line-height:1.5;"><?= esc((string) $b['val']) ?></textarea>
                <div style="font-size:11.5px; color:var(--text-muted); margin-top:6px;">
                    Draf dapat disunting langsung sebelum disalin (Human-in-the-Loop).
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.copy-cnt-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var el = document.getElementById(this.dataset.target);
        if (!el) return;
        el.select();
        navigator.clipboard.writeText(el.value).then(function () {
            var orig = btn.textContent;
            btn.textContent = 'Tersalin!';
            setTimeout(function () { btn.textContent = orig; }, 1400);
        });
    });
});

var form = document.getElementById('gtmContentAiForm');
var genBtn = document.getElementById('btnGenerateGemini');
if (form && genBtn) {
    form.addEventListener('submit', function () {
        genBtn.disabled = true;
        genBtn.textContent = 'Sedang menyusun dengan Gemini...';
    });
    window.addEventListener('pageshow', function () {
        genBtn.disabled = false;
        genBtn.textContent = 'Generate dengan Gemini AI';
    });
}
</script>
<?= $this->endSection() ?>
