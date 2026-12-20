<?php
use App\Libraries\GtmProspectService;

$p = $prospect ?? [];
$val = static function (string $key, $default = '') use ($p) {
    $oldVal = old($key);
    if ($oldVal !== null) {
        return $oldVal;
    }

    return $p[$key] ?? $default;
};

$initSegmen    = (int) $val('skor_segmen', 35);
$initKontak    = (int) $val('skor_kontak', 25);
$initKebutuhan = (int) $val('skor_kebutuhan', 25);
$initAkses     = (int) $val('skor_akses', 15);
$initTotal     = $initSegmen + $initKontak + $initKebutuhan + $initAkses;
$initLevel     = GtmProspectService::determinePriorityLevel($initTotal);
$initInfo      = GtmProspectService::PRIORITY_LEVELS[$initLevel];
?>
<div class="gtm-prospect-form-scope">
    <!-- Identitas & Kontak -->
    <div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:10px; margin-bottom:10px;">
        <div>
            <label class="form-label">Nama Sekolah <span style="color:#dc2626;">*</span></label>
            <input type="text" name="nama_sekolah" class="form-control" value="<?= esc((string) $val('nama_sekolah')) ?>" placeholder="Contoh: SMA Harapan Nusantara" required>
        </div>
        <div>
            <label class="form-label">Jenjang</label>
            <select name="jenjang" class="form-control">
                <?php $curJenjang = (string) $val('jenjang', 'SMA'); ?>
                <?php foreach (['TK', 'SD', 'SMP', 'SMA', 'SMK', 'MA', 'MTS', 'Lainnya'] as $j): ?>
                    <option value="<?= esc($j) ?>" <?= strtoupper($curJenjang) === strtoupper($j) ? 'selected' : '' ?>><?= esc($j) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Status Sekolah</label>
            <?php $curStatusSek = (string) $val('status_sekolah', 'Swasta'); ?>
            <select name="status_sekolah" class="form-control">
                <option value="Swasta" <?= $curStatusSek !== 'Negeri' ? 'selected' : '' ?>>Swasta</option>
                <option value="Negeri" <?= $curStatusSek === 'Negeri' ? 'selected' : '' ?>>Negeri</option>
            </select>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:0.8fr 1.2fr 1fr 1fr; gap:10px; margin-bottom:10px;">
        <div>
            <label class="form-label">NPSN (opsional)</label>
            <input type="text" name="npsn" class="form-control" value="<?= esc((string) $val('npsn')) ?>" placeholder="8 digit NPSN">
        </div>
        <div>
            <label class="form-label">Kota / Kecamatan</label>
            <input type="text" name="kota_kecamatan" class="form-control" value="<?= esc((string) $val('kota_kecamatan')) ?>" placeholder="Bandung / Coblong">
        </div>
        <div>
            <label class="form-label">Nama Kontak PIC</label>
            <input type="text" name="nama_kontak" class="form-control" value="<?= esc((string) $val('nama_kontak')) ?>" placeholder="Ibu Sari / Pak Hendra">
        </div>
        <div>
            <label class="form-label">Jabatan Kontak</label>
            <input type="text" name="jabatan_kontak" class="form-control" value="<?= esc((string) $val('jabatan_kontak')) ?>" placeholder="Kepala Sekolah / Operator / Yayasan">
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:10px; margin-bottom:14px;">
        <div>
            <label class="form-label">No. WhatsApp</label>
            <input type="text" name="no_wa" class="form-control" value="<?= esc((string) $val('no_wa')) ?>" placeholder="0812xxxx / 62812xxxx">
        </div>
        <div>
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= esc((string) $val('email')) ?>" placeholder="admin@sekolah.sch.id">
        </div>
        <div>
            <label class="form-label">Sudut Pesan Outreach</label>
            <?php $curSudut = (string) $val('sudut_pesan', GtmProspectService::MESSAGE_ANGLES[0]); ?>
            <select name="sudut_pesan" class="form-control">
                <?php foreach (GtmProspectService::MESSAGE_ANGLES as $ang): ?>
                    <option value="<?= esc($ang) ?>" <?= $curSudut === $ang ? 'selected' : '' ?>><?= esc($ang) ?></option>
                <?php endforeach; ?>
                <?php if (! in_array($curSudut, GtmProspectService::MESSAGE_ANGLES, true)): ?>
                    <option value="<?= esc($curSudut) ?>" selected><?= esc($curSudut) ?></option>
                <?php endif; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Status Prospek</label>
            <?php $curSt = (string) $val('status_prospek', 'baru'); ?>
            <select name="status_prospek" class="form-control">
                <?php foreach (GtmProspectService::PROSPECT_STATUSES as $sk => $sl): ?>
                    <option value="<?= esc($sk) ?>" <?= $curSt === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Kalkulator Skor Prioritas Real-Time (0–100) -->
    <div style="padding:14px; background:#F8FAFC; border:1px solid #CBD5E1; border-radius:12px; margin-bottom:12px;">
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px;">
            <div>
                <strong style="font-size:14px;">Kalkulator Skor Prioritas Real-Time (0&ndash;100)</strong>
                <div style="font-size:12px; color:var(--text-muted);">Penilaian berkelanjutan tanpa batas hari: pilih preset kriteria atau sesuaikan angka komponen.</div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:13px; color:var(--text-muted);">Skor Total:</span>
                <strong class="js-live-total" style="font-size:22px; color:#1E293B;"><?= $initTotal ?></strong>
                <span style="font-size:12px; color:var(--text-muted);">/ 100</span>
                <span class="badge <?= esc($initInfo['badge']) ?> js-live-priority-badge" style="font-size:12px; padding:6px 10px;">
                    <?= esc($initInfo['range'] . ' • ' . $initInfo['label']) ?>
                </span>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:10px;">
            <?php
            $scoreFields = [
                'skor_segmen'    => ['title' => '1. Segmen Sekolah (0–35)', 'max' => 35, 'val' => $initSegmen],
                'skor_kontak'    => ['title' => '2. Kualitas Kontak (0–25)', 'max' => 25, 'val' => $initKontak],
                'skor_kebutuhan' => ['title' => '3. Sinyal Kebutuhan (0–25)', 'max' => 25, 'val' => $initKebutuhan],
                'skor_akses'     => ['title' => '4. Akses & Jalur (0–15)', 'max' => 15, 'val' => $initAkses],
            ];
            ?>
            <?php foreach ($scoreFields as $fName => $meta): ?>
                <div style="background:#ffffff; border:1px solid #E2E8F0; border-radius:10px; padding:10px;">
                    <label class="form-label" style="font-size:12px; font-weight:700;"><?= esc($meta['title']) ?></label>
                    <select class="form-control js-score-preset" data-target="<?= esc($fName) ?>" style="margin-bottom:6px; font-size:12px;">
                        <option value="">-- Pilih Kriteria --</option>
                        <?php foreach (GtmProspectService::SCORE_PRESETS[$fName] as $preset): ?>
                            <option value="<?= (int) $preset['value'] ?>" <?= (int) $meta['val'] === (int) $preset['value'] ? 'selected' : '' ?>>
                                <?= esc($preset['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input
                        type="number"
                        name="<?= esc($fName) ?>"
                        class="form-control js-score-input"
                        data-field="<?= esc($fName) ?>"
                        min="0"
                        max="<?= (int) $meta['max'] ?>"
                        value="<?= (int) $meta['val'] ?>"
                        required
                    >
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div style="margin-bottom:12px;">
        <label class="form-label">Catatan Follow-Up &amp; Sinyal Kebutuhan</label>
        <textarea name="catatan_follow_up" rows="2" class="form-control" placeholder="Catat sinyal kebutuhan (mis. rapor/KKTP, PPDB, migrasi Excel) & hasil komunikasi..."><?= esc((string) $val('catatan_follow_up')) ?></textarea>
    </div>
</div>

<script>
(function () {
    if (window.__anjanaProspectCalcBound) return;
    window.__anjanaProspectCalcBound = true;

    function recalcScope(scope) {
        var total = 0;
        scope.querySelectorAll('.js-score-input').forEach(function (inp) {
            var max = parseInt(inp.getAttribute('max') || '100', 10);
            var val = parseInt(inp.value || '0', 10);
            if (isNaN(val)) val = 0;
            if (val < 0) val = 0;
            if (val > max) val = max;
            total += val;
        });

        var totalEl = scope.querySelector('.js-live-total');
        var badgeEl = scope.querySelector('.js-live-priority-badge');
        if (totalEl) totalEl.textContent = String(total);
        if (badgeEl) {
            if (total >= 80) {
                badgeEl.className = 'badge badge-danger js-live-priority-badge';
                badgeEl.textContent = '80\u2013100 \u2022 Prioritas 1 (Sangat Tinggi)';
            } else if (total >= 50) {
                badgeEl.className = 'badge badge-warning js-live-priority-badge';
                badgeEl.textContent = '50\u201379 \u2022 Prioritas 2 (Menengah)';
            } else {
                badgeEl.className = 'badge badge-secondary js-live-priority-badge';
                badgeEl.textContent = '0\u201349 \u2022 Prioritas 3 (Rendah / Pantau)';
            }
        }
    }

    document.querySelectorAll('.gtm-prospect-form-scope').forEach(function (scope) {
        scope.querySelectorAll('.js-score-preset').forEach(function (sel) {
            sel.addEventListener('change', function () {
                if (sel.value === '') return;
                var inp = scope.querySelector('.js-score-input[data-field="' + sel.dataset.target + '"]');
                if (inp) {
                    inp.value = sel.value;
                    recalcScope(scope);
                }
            });
        });

        scope.querySelectorAll('.js-score-input').forEach(function (inp) {
            inp.addEventListener('input', function () {
                var sel = scope.querySelector('.js-score-preset[data-target="' + inp.dataset.field + '"]');
                if (sel) {
                    var matched = false;
                    Array.prototype.forEach.call(sel.options, function (opt) {
                        if (opt.value !== '' && opt.value === String(inp.value).trim()) matched = true;
                    });
                    sel.value = matched ? String(inp.value).trim() : '';
                }
                recalcScope(scope);
            });
        });

        recalcScope(scope);
    });
})();
</script>
