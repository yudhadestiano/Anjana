<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$predBadge = static function (?string $p): string {
    return match ($p) {
        'A'     => 'badge-success',
        'B'     => 'badge-info',
        'C'     => 'badge-warning',
        'D'     => 'badge-danger',
        default => 'badge-muted',
    };
};

$wF      = (int) ($effectiveConfig['bobot_formatif'] ?? 40);
$wS      = (int) ($effectiveConfig['bobot_sumatif'] ?? 40);
$wP      = (int) ($effectiveConfig['bobot_proyek'] ?? 20);
$kkmVal  = (int) ($effectiveConfig['kkm'] ?? 75);
$rndMode = (string) ($effectiveConfig['pembulatan'] ?? 'bulat');
$isLocked = ! empty($periodStatus['is_locked']);
$mapelNama = $selectedPengajaran['nama_mapel'] ?? 'Mata Pelajaran';
?>

<div class="card">
    <div class="card-header" style="gap:10px; flex-wrap:wrap;">
        <form method="get" action="<?= site_url('guru/nilai') ?>" class="filter-form">
            <select name="tahun_ajaran_id" class="form-control form-control-inline">
                <?php foreach ($tahunAjaranList as $ta): ?>
                    <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                        <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                        <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : ' - Arsip' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($pengajaranList !== []): ?>
                <select name="pengajaran_id" class="form-control form-control-inline" style="min-width:250px;">
                    <?php foreach ($pengajaranList as $pg): ?>
                        <option value="<?= (int) $pg['id'] ?>" <?= ($selectedPengajaran && (int) $selectedPengajaran['id'] === (int) $pg['id']) ? 'selected' : '' ?>>
                            <?= esc($pg['nama_kelas'] . ' — ' . $pg['kode_mapel'] . ' ' . $pg['nama_mapel']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </form>

        <div class="toolbar" style="gap:8px; flex-wrap:wrap;">
            <?php if ($waliKelasCount > 0): ?>
                <a href="<?= site_url('guru/nilai/wali-kelas?tahun_ajaran_id=' . (int) $selectedTa) ?>" class="btn btn-secondary btn-sm">
                    Rekap Wali Kelas (Sikap &amp; Absensi)
                </a>
            <?php endif; ?>

            <?php if ($selectedPengajaran && ! $isReadOnly): ?>
                <button type="button" class="btn btn-secondary btn-sm" data-open-modal="modalImportNilai">
                    Import / Template Excel
                </button>
            <?php endif; ?>

            <?php if ($selectedPengajaran): ?>
                <span class="badge <?= $isReadOnly ? ($isLocked ? 'badge-info' : 'badge-warning') : 'badge-success' ?>">
                    <?php if ($isLocked): ?>
                        Periode Final (Terkunci Admin)
                    <?php elseif (! $isTaActive): ?>
                        Mode Arsip (Read-Only)
                    <?php else: ?>
                        Draft Periode (Dapat Diubah)
                    <?php endif; ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (! $guru): ?>
        <div class="card-body">
            <p class="empty-state">Akun Anda belum tertaut ke profil data guru. Hubungi Admin.</p>
        </div>
    <?php elseif ($pengajaranList === []): ?>
        <div class="card-body">
            <p class="empty-state">Anda belum memiliki penugasan kelas &amp; mata pelajaran pada tahun ajaran ini. Hubungi Admin untuk penugasan mapel.</p>
        </div>
    <?php elseif ($siswaNilai === []): ?>
        <div class="card-body">
            <p class="empty-state">Belum ada siswa aktif yang ditempatkan di kelas <?= esc($selectedPengajaran['nama_kelas'] ?? '-') ?> pada tahun ajaran ini.</p>
        </div>
    <?php else: ?>
        <form method="post" action="<?= site_url('guru/nilai/simpan') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="pengajaran_id" value="<?= (int) $selectedPengajaran['id'] ?>">

            <div class="card-body" style="padding:12px 18px; background:var(--surface-subtle); border-bottom:1px solid var(--border); display:flex; flex-wrap:wrap; justify-content:space-between; gap:8px; align-items:center;">
                <div style="font-size:12.5px; color:var(--text-muted);">
                    Komposisi Bobot <strong><?= esc($mapelNama) ?></strong>:
                    <strong>Formatif <?= $wF ?>%</strong> +
                    <strong>Sumatif <?= $wS ?>%</strong> +
                    <strong>Proyek <?= $wP ?>%</strong><?= $wP === 0 ? ' (opsional)' : '' ?>
                    &bull; KKTP/KKM: <strong><?= $kkmVal ?></strong>
                    &bull; Mode Pembulatan: <strong><?= esc($rndMode) ?></strong>.
                    <span style="display:inline-block;">Batas nilai tiap komponen: <strong>0&ndash;100</strong>. Komponen kosong tidak dianggap 0, melainkan ditandai <em>Belum Lengkap</em>.</span>
                </div>
                <span id="scoreLimitNotice" style="display:none; font-size:12px; font-weight:600; color:#b45309;">Nilai maksimal yang diperbolehkan adalah 100.</span>
            </div>

            <div class="table-responsive">
                <table class="table" id="guruNilaiTable">
                    <thead>
                        <tr>
                            <th style="min-width:170px;">Siswa</th>
                            <th style="width:96px;">Formatif (<?= $wF ?>%)</th>
                            <th style="width:96px;">Sumatif (<?= $wS ?>%)</th>
                            <th style="width:96px;">Proyek (<?= $wP ?>%)</th>
                            <th style="width:110px;">Nilai Akhir &amp; Status</th>
                            <th style="width:90px;">Predikat</th>
                            <th style="min-width:265px;">Deskripsi Capaian Kompetensi</th>
                            <th style="width:118px;">Rapor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siswaNilai as $row): ?>
                            <?php
                            $sid       = (int) $row['siswa_id'];
                            $missing   = $row['missing_components'] ?? [];
                            $statusKel = $row['status_kelengkapan'] ?? 'kosong';
                            ?>
                            <tr class="nilai-row" data-siswa-id="<?= $sid ?>" data-siswa-nama="<?= esc($row['nama_siswa']) ?>">
                                <td>
                                    <strong><?= esc($row['nama_siswa']) ?></strong><br>
                                    <small style="color:var(--text-muted);">NIS: <?= esc($row['nis']) ?></small>
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="nilai[<?= $sid ?>][formatif]"
                                        class="form-control score-input inp-formatif"
                                        min="0" max="100" step="0.01"
                                        placeholder="0-100"
                                        value="<?= $row['nilai_formatif'] !== null ? esc((string) $row['nilai_formatif']) : '' ?>"
                                        <?= $isReadOnly ? 'disabled' : '' ?>
                                    >
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="nilai[<?= $sid ?>][sumatif]"
                                        class="form-control score-input inp-sumatif"
                                        min="0" max="100" step="0.01"
                                        placeholder="0-100"
                                        value="<?= $row['nilai_sumatif'] !== null ? esc((string) $row['nilai_sumatif']) : '' ?>"
                                        <?= $isReadOnly ? 'disabled' : '' ?>
                                    >
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="nilai[<?= $sid ?>][proyek]"
                                        class="form-control score-input inp-proyek"
                                        min="0" max="100" step="0.01"
                                        placeholder="<?= $wP === 0 ? 'Opsional' : '0-100' ?>"
                                        value="<?= $row['nilai_proyek'] !== null ? esc((string) $row['nilai_proyek']) : '' ?>"
                                        <?= $isReadOnly ? 'disabled' : '' ?>
                                    >
                                </td>
                                <td>
                                    <strong class="live-final" style="font-size:15px;">
                                        <?= $row['nilai_akhir'] !== null ? esc(number_format((float) $row['nilai_akhir'], $rndMode === 'bulat' ? 0 : 2)) : '-' ?>
                                    </strong>
                                    <div class="live-status" style="margin-top:3px;">
                                        <?php if ($statusKel === 'lengkap'): ?>
                                            <span class="badge badge-success" style="font-size:10.5px;">Lengkap</span>
                                        <?php elseif ($statusKel === 'sebagian'): ?>
                                            <span class="badge badge-warning" style="font-size:10.5px;" title="Komponen kosong: <?= esc(implode(', ', $missing)) ?>">
                                                Kurang: <?= esc(implode(', ', $missing)) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-muted" style="font-size:10.5px;">Kosong</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge live-pred <?= $predBadge($row['predikat']) ?>">
                                        <?= esc($row['predikat'] ?? '-') ?>
                                    </span>
                                    <div class="live-pred-label" style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                        <?= esc((string) ($row['predikat_label_efektif'] ?? '')) ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="display:flex; flex-direction:column; gap:5px;">
                                        <input
                                            type="text"
                                            name="nilai[<?= $sid ?>][deskripsi_keunggulan]"
                                            class="form-control inp-keunggulan"
                                            placeholder="Keunggulan / kompetensi yang dikuasai..."
                                            value="<?= esc((string) ($row['deskripsi_keunggulan'] ?? '')) ?>"
                                            <?= $isReadOnly ? 'disabled' : '' ?>
                                        >
                                        <input
                                            type="text"
                                            name="nilai[<?= $sid ?>][deskripsi_peningkatan]"
                                            class="form-control inp-peningkatan"
                                            placeholder="Area yang perlu ditingkatkan..."
                                            value="<?= esc((string) ($row['deskripsi_peningkatan'] ?? '')) ?>"
                                            <?= $isReadOnly ? 'disabled' : '' ?>
                                        >
                                        <?php if (! $isReadOnly): ?>
                                            <button type="button" class="btn btn-secondary btn-sm btn-open-tpl" style="align-self:flex-start; padding:3px 9px; font-size:11.5px;">
                                                Bantu Kalimat Deskripsi
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="actions-cell">
                                    <a href="<?= site_url('guru/nilai/cetak/' . $sid . '?tahun_ajaran_id=' . (int) $selectedTa) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                                        Cetak PDF A4
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (! $isReadOnly): ?>
                <div class="modal-footer" style="justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary">Simpan Semua Nilai &amp; Deskripsi</button>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>

<?php if ($selectedPengajaran && ! $isReadOnly): ?>
<!-- Modal Import / Download Template Nilai Excel/CSV -->
<div class="modal-backdrop" id="modalImportNilai">
    <div class="modal" style="max-width:540px;">
        <div class="modal-header">
            <h3>Import Cepat Nilai (Excel / CSV)</h3>
            <button type="button" class="alert-close" data-close-modal="modalImportNilai">&times;</button>
        </div>
        <div class="modal-body">
            <p style="font-size:13px; color:var(--text-muted); margin-top:0;">
                Unduh template Excel/CSV yang sudah terisi daftar siswa aktif kelas <strong><?= esc($selectedPengajaran['nama_kelas']) ?></strong>, lengkapi kolom <code>formatif</code>, <code>sumatif</code>, <code>proyek</code>, dan deskripsi capaian, lalu unggah kembali.
            </p>
            <div style="display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap;">
                <a href="<?= site_url('guru/nilai/template?pengajaran_id=' . (int) $selectedPengajaran['id'] . '&format=xlsx') ?>" class="btn btn-secondary btn-sm">
                    Download Template (.xlsx)
                </a>
                <a href="<?= site_url('guru/nilai/template?pengajaran_id=' . (int) $selectedPengajaran['id'] . '&format=csv') ?>" class="btn btn-secondary btn-sm">
                    Download Template (.csv)
                </a>
            </div>

            <form method="post" action="<?= site_url('guru/nilai/import') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="pengajaran_id" value="<?= (int) $selectedPengajaran['id'] ?>">
                <div class="form-group">
                    <label for="file_nilai" style="font-size:13px; font-weight:600;">Unggah File Nilai (.xlsx / .xls / .csv)</label>
                    <input type="file" id="file_nilai" name="file_nilai" class="form-control" accept=".xlsx,.xls,.csv" required>
                </div>
                <button type="submit" class="btn btn-primary">Proses Impor Nilai</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal Template Deskripsi Capaian -->
<div class="modal-backdrop" id="modalTemplateDeskripsi">
    <div class="modal" style="max-width:640px;">
        <div class="modal-header">
            <h3>Bantuan Kalimat Deskripsi Capaian &mdash; <span id="tplStudentName">Siswa</span></h3>
            <button type="button" class="alert-close" data-close-modal="modalTemplateDeskripsi">&times;</button>
        </div>
        <div class="modal-body">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:12px;">
                <label style="font-size:12.5px; font-weight:600;">Filter Predikat:</label>
                <select id="tplPredSelect" class="form-control" style="max-width:220px;">
                    <option value="A">Predikat A (Sangat Baik)</option>
                    <option value="B">Predikat B (Baik)</option>
                    <option value="C">Predikat C (Cukup)</option>
                    <option value="D">Predikat D (Perlu Bimbingan)</option>
                </select>
            </div>
            <div style="margin-bottom:14px;">
                <strong style="font-size:13px; color:#047857;">Pilihan Kalimat Keunggulan (Dikuasai)</strong>
                <div id="tplKeunggulanList" style="display:flex; flex-direction:column; gap:8px; margin-top:6px;"></div>
            </div>
            <div>
                <strong style="font-size:13px; color:#b45309;">Pilihan Kalimat Perlu Ditingkatkan</strong>
                <div id="tplPeningkatanList" style="display:flex; flex-direction:column; gap:8px; margin-top:6px;"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-modal="modalTemplateDeskripsi">Selesai</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    var wF = <?= $wF ?>;
    var wS = <?= $wS ?>;
    var wP = <?= $wP ?>;
    var kkm = <?= $kkmVal ?>;
    var rndMode = <?= json_encode($rndMode) ?>;
    var mapelNama = <?= json_encode($mapelNama) ?>;
    var templates = <?= json_encode($descriptionTemplates, JSON_UNESCAPED_UNICODE) ?>;

    function roundScore(val) {
        if (rndMode === 'satu_desimal') return Math.round(val * 10) / 10;
        if (rndMode === 'dua_desimal') return Math.round(val * 100) / 100;
        if (rndMode === 'atas') return Math.ceil(val);
        if (rndMode === 'bawah') return Math.floor(val);
        return Math.round(val);
    }

    function predicateFor(score) {
        if (score === null) return { huruf: '-', label: '', cls: 'badge-muted' };
        if (score < kkm) return { huruf: 'D', label: 'Perlu Bimbingan', cls: 'badge-danger' };
        if (kkm >= 100) return { huruf: 'A', label: 'Sangat Baik', cls: 'badge-success' };
        var step = (100 - kkm) / 3;
        var bMin = Math.round(kkm + step);
        var aMin = Math.round(kkm + step * 2);
        if (score >= aMin) return { huruf: 'A', label: 'Sangat Baik', cls: 'badge-success' };
        if (score >= bMin) return { huruf: 'B', label: 'Baik', cls: 'badge-info' };
        return { huruf: 'C', label: 'Cukup', cls: 'badge-warning' };
    }

    function parseNum(str) {
        if (str === '' || str === null || str === undefined) return null;
        var n = parseFloat(String(str).replace(',', '.'));
        return isNaN(n) ? null : n;
    }

    function recalcRow(tr) {
        var f = parseNum(tr.querySelector('.inp-formatif')?.value);
        var s = parseNum(tr.querySelector('.inp-sumatif')?.value);
        var p = parseNum(tr.querySelector('.inp-proyek')?.value);

        var comps = [
            { label: 'Formatif', val: f, w: wF },
            { label: 'Sumatif', val: s, w: wS },
            { label: 'Proyek', val: p, w: wP }
        ];
        var missing = [];
        var wSum = 0;
        var wFilled = 0;
        var fallback = [];

        comps.forEach(function (c) {
            if (c.val !== null) fallback.push(c.val);
            if (c.w <= 0) return;
            if (c.val === null) {
                missing.push(c.label);
            } else {
                wSum += c.val * c.w;
                wFilled += c.w;
            }
        });

        var finalEl = tr.querySelector('.live-final');
        var predEl = tr.querySelector('.live-pred');
        var labelEl = tr.querySelector('.live-pred-label');
        var statusEl = tr.querySelector('.live-status');

        if (wFilled === 0 && fallback.length === 0) {
            finalEl.textContent = '-';
            predEl.textContent = '-';
            predEl.className = 'badge live-pred badge-muted';
            labelEl.textContent = '';
            statusEl.innerHTML = '<span class="badge badge-muted" style="font-size:10.5px;">Kosong</span>';
            return;
        }

        var raw = wFilled > 0 ? (wSum / wFilled) : (fallback.reduce(function (a, b) { return a + b; }, 0) / fallback.length);
        var fin = roundScore(raw);
        var pr = predicateFor(fin);

        finalEl.textContent = rndMode === 'bulat' ? String(fin) : fin.toFixed(rndMode === 'satu_desimal' ? 1 : 2);
        predEl.textContent = pr.huruf;
        predEl.className = 'badge live-pred ' + pr.cls;
        labelEl.textContent = pr.label;

        if (missing.length === 0) {
            statusEl.innerHTML = '<span class="badge badge-success" style="font-size:10.5px;">Lengkap</span>';
        } else {
            statusEl.innerHTML = '<span class="badge badge-warning" style="font-size:10.5px;">Kurang: ' + missing.join(', ') + '</span>';
        }
    }

    var limitNotice = document.getElementById('scoreLimitNotice');
    var limitTimer = null;

    function enforceScoreBounds(inp) {
        var raw = String(inp.value || '').replace(',', '.').trim();
        if (raw === '') return;
        var val = parseFloat(raw);
        if (isNaN(val)) {
            inp.value = '';
            return;
        }
        if (val > 100) {
            inp.value = '100';
            if (limitNotice) {
                limitNotice.style.display = 'inline-block';
                clearTimeout(limitTimer);
                limitTimer = setTimeout(function () {
                    limitNotice.style.display = 'none';
                }, 2500);
            }
        } else if (val < 0) {
            inp.value = '0';
        }
    }

    document.querySelectorAll('#guruNilaiTable .score-input').forEach(function (inp) {
        inp.addEventListener('keydown', function (e) {
            if (['e', 'E', '+', '-'].indexOf(e.key) !== -1) {
                e.preventDefault();
            }
        });
        inp.addEventListener('input', function () {
            enforceScoreBounds(inp);
            var tr = inp.closest('tr.nilai-row');
            if (tr) recalcRow(tr);
        });
        inp.addEventListener('blur', function () {
            enforceScoreBounds(inp);
            var tr = inp.closest('tr.nilai-row');
            if (tr) recalcRow(tr);
        });
    });

    var activeRow = null;
    var modalTpl = document.getElementById('modalTemplateDeskripsi');
    var predSelect = document.getElementById('tplPredSelect');

    function renderTplOptions(pred) {
        var bucket = templates[pred] || templates['B'] || { keunggulan: [], peningkatan: [] };
        var kList = document.getElementById('tplKeunggulanList');
        var pList = document.getElementById('tplPeningkatanList');
        kList.innerHTML = '';
        pList.innerHTML = '';

        (bucket.keunggulan || []).forEach(function (txt) {
            var resolved = txt.replace(/\{mapel\}/g, mapelNama);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-secondary btn-sm';
            btn.style.cssText = 'text-align:left; white-space:normal; font-weight:400;';
            btn.textContent = resolved;
            btn.addEventListener('click', function () {
                if (activeRow) activeRow.querySelector('.inp-keunggulan').value = resolved;
            });
            kList.appendChild(btn);
        });

        (bucket.peningkatan || []).forEach(function (txt) {
            var resolved = txt.replace(/\{mapel\}/g, mapelNama);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-secondary btn-sm';
            btn.style.cssText = 'text-align:left; white-space:normal; font-weight:400;';
            btn.textContent = resolved;
            btn.addEventListener('click', function () {
                if (activeRow) activeRow.querySelector('.inp-peningkatan').value = resolved;
            });
            pList.appendChild(btn);
        });
    }

    document.querySelectorAll('.btn-open-tpl').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeRow = btn.closest('tr.nilai-row');
            if (!activeRow || !modalTpl) return;
            document.getElementById('tplStudentName').textContent = activeRow.dataset.siswaNama || 'Siswa';
            var curPred = (activeRow.querySelector('.live-pred')?.textContent || 'B').trim();
            if (!templates[curPred]) curPred = 'B';
            predSelect.value = curPred;
            renderTplOptions(curPred);
            modalTpl.classList.add('open');
        });
    });

    if (predSelect) {
        predSelect.addEventListener('change', function () {
            renderTplOptions(predSelect.value);
        });
    }
})();
</script>
<?= $this->endSection() ?>
