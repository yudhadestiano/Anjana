<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$predikatFromAvg = static function (?float $avg, int $kkm = 75): array {
    if ($avg === null) {
        return ['badge-muted', '-'];
    }
    if ($avg < $kkm) {
        return ['badge-danger', 'D'];
    }
    $step = (100 - $kkm) / 3;
    $bMin = round($kkm + $step);
    $aMin = round($kkm + ($step * 2));
    if ($avg >= $aMin) {
        return ['badge-success', 'A'];
    }
    if ($avg >= $bMin) {
        return ['badge-info', 'B'];
    }
    return ['badge-warning', 'C'];
};

$isLocked = ! empty($periodStatus['is_locked']);
$schoolKkm = (int) ($schoolConfig['kkm'] ?? 75);
?>

<div class="card" style="margin-bottom:16px; border-left:4px solid <?= $isLocked ? '#10b981' : '#f59e0b' ?>;">
    <div class="card-body" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px;">
        <div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <span class="badge <?= $isLocked ? 'badge-success' : 'badge-warning' ?>">
                    <?= $isLocked ? 'PERIODE FINAL (TERKUNCI)' : 'PERIODE DRAFT (AKTIF)' ?>
                </span>
                <strong style="font-size:14px;">
                    Bobot Standar: Formatif <?= (int) $schoolConfig['bobot_formatif'] ?>% &bull;
                    Sumatif <?= (int) $schoolConfig['bobot_sumatif'] ?>% &bull;
                    Proyek <?= (int) $schoolConfig['bobot_proyek'] ?>%
                </strong>
                <span style="color:var(--text-muted); font-size:13px;">
                    &bull; KKTP/KKM: <strong><?= $schoolKkm ?></strong>
                    &bull; Pembulatan: <strong><?= esc($roundingModes[$schoolConfig['pembulatan']] ?? $schoolConfig['pembulatan']) ?></strong>
                </span>
            </div>
            <div style="margin-top:6px; font-size:12.5px; color:var(--text-muted);">
                <?php if ($isLocked): ?>
                    Dikunci oleh <strong><?= esc($periodStatus['locked_by_name'] ?? 'Admin') ?></strong>
                    pada <?= esc((string) ($periodStatus['locked_at'] ?? '-')) ?>.
                    Guru tidak dapat mengubah nilai hingga kunci dibuka.
                <?php else: ?>
                    Nilai masih berstatus Draft dan dapat diperbarui oleh guru mapel &amp; wali kelas.
                    <?php if ($incompleteTotal > 0): ?>
                        <strong style="color:#b45309;">Terdapat <?= (int) $incompleteTotal ?> entri nilai yang komponennya belum lengkap.</strong>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($selectedTa > 0): ?>
            <form method="post" action="<?= site_url('admin/nilai/periode-status') ?>" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <?= csrf_field() ?>
                <input type="hidden" name="tahun_ajaran_id" value="<?= (int) $selectedTa ?>">
                <?php if ($isLocked): ?>
                    <input type="hidden" name="status" value="draft">
                    <button type="submit" class="btn btn-secondary btn-sm" onclick="return confirm('Buka kunci periode agar guru bisa merevisi nilai kembali?')">
                        Buka Kunci (Kembali ke Draft)
                    </button>
                <?php else: ?>
                    <input type="hidden" name="status" value="final">
                    <?php if ($incompleteTotal > 0): ?>
                        <label style="font-size:12px; display:inline-flex; align-items:center; gap:5px; cursor:pointer; color:var(--text-muted);">
                            <input type="checkbox" name="allow_incomplete" value="1">
                            Izinkan kunci walau ada <?= (int) $incompleteTotal ?> nilai belum lengkap
                        </label>
                    <?php else: ?>
                        <input type="hidden" name="allow_incomplete" value="1">
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Finalisasi & kunci periode penilaian ini? Nilai yang sudah masuk tidak dapat diubah oleh guru sampai dibuka kembali.')">
                        Finalisasi &amp; Kunci Rapor
                    </button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('admin/nilai') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari NIS atau nama siswa...">
            <select name="tahun_ajaran_id" class="form-control form-control-inline">
                <option value="0">Semua Tahun Ajaran</option>
                <?php foreach ($tahunAjaranList as $ta): ?>
                    <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                        <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                        <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="kelas_id" class="form-control form-control-inline">
                <option value="0">Semua Kelas</option>
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= $kelasId === (int) $k['id'] ? 'selected' : '' ?>>
                        <?= esc($k['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($q !== '' || $kelasId > 0): ?>
                <a href="<?= site_url('admin/nilai?tahun_ajaran_id=' . $selectedTa) ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
        <div class="toolbar">
            <a href="<?= site_url('admin/nilai/leger?tahun_ajaran_id=' . (int) $selectedTa . ($kelasId > 0 ? '&kelas_id=' . (int) $kelasId : '')) ?>" class="btn btn-secondary">Leger &amp; Cetak Rapor Kelas</a>
            <button type="button" class="btn btn-primary" data-open-modal="modalKonfigurasiBobot">Konfigurasi Bobot &amp; KKTP</button>
            <a href="<?= site_url('admin/nilai/sikap-absensi?tahun_ajaran_id=' . (int) $selectedTa) ?>" class="btn btn-secondary">Sikap, Absensi &amp; Ekskul</a>
            <a href="<?= site_url('admin/pengajaran') ?>" class="btn btn-secondary">Atur Guru Pengampu</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama Siswa (Klik untuk Detail Rapor)</th>
                    <th>Kelas</th>
                    <th>Mapel Dinilai</th>
                    <th>Rata-Rata</th>
                    <th>Predikat</th>
                    <th>Nilai Tertinggi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="8" class="empty-state">Tidak ada siswa yang sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <?php
                        $avg = $row['rata_rata'] !== null ? round((float) $row['rata_rata'], 2) : null;
                        [$badgeClass, $pred] = $predikatFromAvg($avg, $schoolKkm);
                        $detailUrl = site_url('admin/nilai/siswa/' . (int) $row['siswa_id'] . '?tahun_ajaran_id=' . $selectedTa);
                        $belumLengkap = (int) ($row['jumlah_belum_lengkap'] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <img
                                    src="<?= site_url('media/siswa/' . (int) $row['siswa_id']) ?>?v=<?= esc(urlencode((string) ($row['updated_at'] ?? '1'))) ?>"
                                    alt="Foto <?= esc($row['nama_siswa']) ?>"
                                    style="width:38px; height:38px; object-fit:cover; border-radius:8px; border:1px solid var(--border); background:var(--surface-subtle);"
                                >
                            </td>
                            <td>
                                <a href="<?= $detailUrl ?>" style="font-weight:700; font-size:14px;">
                                    <?= esc($row['nama_siswa']) ?>
                                </a><br>
                                <small style="color:var(--text-muted);">NIS: <?= esc($row['nis']) ?></small>
                            </td>
                            <td><?= esc($row['nama_kelas'] ?? '-') ?></td>
                            <td>
                                <?= (int) $row['jumlah_mapel'] ?> mapel
                                <?php if ($belumLengkap > 0): ?>
                                    <br><span class="badge badge-warning" style="font-size:11px;"><?= $belumLengkap ?> belum lengkap</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= $avg !== null ? esc(number_format($avg, 2)) : '-' ?></strong></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= esc($pred) ?></span></td>
                            <td><?= $row['nilai_tertinggi'] !== null ? esc(number_format((float) $row['nilai_tertinggi'], 2)) : '-' ?></td>
                            <td>
                                <a href="<?= $detailUrl ?>" class="btn btn-primary btn-sm">Detail &amp; Rapor &rarr;</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <span>Menampilkan halaman <?= (int) $page ?> dari <?= (int) $totalPages ?> (Total <?= (int) $total ?> siswa)</span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('admin/nilai?' . http_build_query(['q' => $q, 'tahun_ajaran_id' => $selectedTa, 'kelas_id' => $kelasId, 'page' => $page - 1])) ?>">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('admin/nilai?' . http_build_query(['q' => $q, 'tahun_ajaran_id' => $selectedTa, 'kelas_id' => $kelasId, 'page' => $page + 1])) ?>">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Konfigurasi Bobot Penilaian & KKTP -->
<div class="modal-backdrop" id="modalKonfigurasiBobot">
    <div class="modal" style="max-width:780px;">
        <div class="modal-header">
            <h3>Konfigurasi Bobot Penilaian &amp; KKTP Sekolah</h3>
            <button type="button" class="alert-close" data-close-modal="modalKonfigurasiBobot">&times;</button>
        </div>
        <div class="modal-body" style="max-height:64vh; overflow-y:auto;">
            <!-- Form 1: Standar Default Sekolah -->
            <form method="post" action="<?= site_url('admin/nilai/konfigurasi') ?>" style="padding:14px; background:var(--surface-subtle); border:1px solid var(--border); border-radius:10px; margin-bottom:18px;">
                <?= csrf_field() ?>
                <input type="hidden" name="tahun_ajaran_id" value="<?= (int) $selectedTa ?>">
                <input type="hidden" name="mapel_id" value="0">

                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                    <strong style="font-size:14px;">1. Pengaturan Default Sekolah</strong>
                    <span id="schoolWeightSumBadge" class="badge badge-success">Total: 100%</span>
                </div>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(135px, 1fr)); gap:10px; margin-bottom:12px;">
                    <div>
                        <label style="font-size:12px; font-weight:600;">Bobot Formatif (%)</label>
                        <input type="number" name="bobot_formatif" id="schFormatif" class="form-control sch-weight-input" min="0" max="100" value="<?= (int) $schoolConfig['bobot_formatif'] ?>" required>
                    </div>
                    <div>
                        <label style="font-size:12px; font-weight:600;">Bobot Sumatif (%)</label>
                        <input type="number" name="bobot_sumatif" id="schSumatif" class="form-control sch-weight-input" min="0" max="100" value="<?= (int) $schoolConfig['bobot_sumatif'] ?>" required>
                    </div>
                    <div>
                        <label style="font-size:12px; font-weight:600;">Bobot Proyek (%)</label>
                        <input type="number" name="bobot_proyek" id="schProyek" class="form-control sch-weight-input" min="0" max="100" value="<?= (int) $schoolConfig['bobot_proyek'] ?>" required>
                    </div>
                    <div>
                        <label style="font-size:12px; font-weight:600;">KKTP / KKM Default</label>
                        <input type="number" name="kkm" class="form-control" min="0" max="100" value="<?= (int) $schoolConfig['kkm'] ?>" required>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:10px; margin-bottom:12px;">
                    <div>
                        <label style="font-size:12px; font-weight:600;">Mode Pembulatan Nilai Akhir</label>
                        <select name="pembulatan" class="form-control">
                            <?php foreach ($roundingModes as $rk => $rv): ?>
                                <option value="<?= esc($rk) ?>" <?= ($schoolConfig['pembulatan'] ?? 'bulat') === $rk ? 'selected' : '' ?>><?= esc($rv) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:12px; font-weight:600;">Format Tampilan Predikat</label>
                        <select name="gaya_predikat" class="form-control">
                            <?php foreach ($predicateStyles as $pk => $pv): ?>
                                <option value="<?= esc($pk) ?>" <?= ($schoolConfig['gaya_predikat'] ?? 'keduanya') === $pk ? 'selected' : '' ?>><?= esc($pv) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-sm" id="btnSaveSchoolCfg">Simpan Standar Default Sekolah</button>
            </form>

            <!-- Form 2: Override Khusus per Mata Pelajaran -->
            <form method="post" action="<?= site_url('admin/nilai/konfigurasi') ?>" style="padding:14px; border:1px solid var(--border); border-radius:10px; margin-bottom:16px;">
                <?= csrf_field() ?>
                <input type="hidden" name="tahun_ajaran_id" value="<?= (int) $selectedTa ?>">

                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                    <strong style="font-size:14px;">2. Override Bobot &amp; KKTP Khusus Mata Pelajaran (Opsional)</strong>
                    <span id="mapelWeightSumBadge" class="badge badge-info">Pilih Mapel</span>
                </div>

                <div style="display:grid; grid-template-columns:2fr 1fr 1fr 1fr 1fr; gap:8px; margin-bottom:10px;">
                    <div>
                        <label style="font-size:12px; font-weight:600;">Mata Pelajaran</label>
                        <select name="mapel_id" id="ovrMapelSelect" class="form-control" required>
                            <option value="">-- Pilih Mapel --</option>
                            <?php foreach ($mapelList as $mpl): ?>
                                <?php
                                $mKey = 'MAPEL_' . (int) $mpl['id'];
                                $mCfg = $allConfigs[$mKey] ?? null;
                                $mFmt = $mCfg ? (int) $mCfg['bobot_formatif'] : (int) $schoolConfig['bobot_formatif'];
                                $mSum = $mCfg ? (int) $mCfg['bobot_sumatif'] : (int) $schoolConfig['bobot_sumatif'];
                                $mPrj = $mCfg ? (int) $mCfg['bobot_proyek'] : (int) $schoolConfig['bobot_proyek'];
                                $mKkm = $mCfg ? (int) $mCfg['kkm'] : (int) ($mpl['kkm'] ?? $schoolConfig['kkm']);
                                ?>
                                <option
                                    value="<?= (int) $mpl['id'] ?>"
                                    data-f="<?= $mFmt ?>"
                                    data-s="<?= $mSum ?>"
                                    data-p="<?= $mPrj ?>"
                                    data-kkm="<?= $mKkm ?>"
                                    data-rnd="<?= esc($mCfg['pembulatan'] ?? $schoolConfig['pembulatan']) ?>"
                                    data-pred="<?= esc($mCfg['gaya_predikat'] ?? $schoolConfig['gaya_predikat']) ?>"
                                >
                                    <?= esc($mpl['kode_mapel'] . ' - ' . $mpl['nama_mapel']) ?>
                                    <?= $mCfg ? ' [Override]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:12px; font-weight:600;">Formatif %</label>
                        <input type="number" name="bobot_formatif" id="ovrFormatif" class="form-control ovr-weight-input" min="0" max="100" value="<?= (int) $schoolConfig['bobot_formatif'] ?>" required>
                    </div>
                    <div>
                        <label style="font-size:12px; font-weight:600;">Sumatif %</label>
                        <input type="number" name="bobot_sumatif" id="ovrSumatif" class="form-control ovr-weight-input" min="0" max="100" value="<?= (int) $schoolConfig['bobot_sumatif'] ?>" required>
                    </div>
                    <div>
                        <label style="font-size:12px; font-weight:600;">Proyek %</label>
                        <input type="number" name="bobot_proyek" id="ovrProyek" class="form-control ovr-weight-input" min="0" max="100" value="<?= (int) $schoolConfig['bobot_proyek'] ?>" required>
                    </div>
                    <div>
                        <label style="font-size:12px; font-weight:600;">KKTP/KKM</label>
                        <input type="number" name="kkm" id="ovrKkm" class="form-control" min="0" max="100" value="<?= (int) $schoolConfig['kkm'] ?>" required>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:10px;">
                    <select name="pembulatan" id="ovrPembulatan" class="form-control">
                        <?php foreach ($roundingModes as $rk => $rv): ?>
                            <option value="<?= esc($rk) ?>"><?= esc($rv) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="gaya_predikat" id="ovrGayaPredikat" class="form-control">
                        <?php foreach ($predicateStyles as $pk => $pv): ?>
                            <option value="<?= esc($pk) ?>"><?= esc($pv) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="submit" name="action" value="save" class="btn btn-primary btn-sm">Simpan Override Mapel</button>
                    <button type="submit" name="action" value="reset_mapel" class="btn btn-secondary btn-sm">Reset ke Default Sekolah</button>
                </div>
            </form>

            <!-- Tabel Ringkas Konfigurasi Efektif per Mapel -->
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mata Pelajaran</th>
                            <th>Sumber Aturan</th>
                            <th>Formatif / Sumatif / Proyek</th>
                            <th>KKTP/KKM</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mapelList as $mpl): ?>
                            <?php
                            $mKey = 'MAPEL_' . (int) $mpl['id'];
                            $cfg  = $allConfigs[$mKey] ?? null;
                            $f    = $cfg ? (int) $cfg['bobot_formatif'] : (int) $schoolConfig['bobot_formatif'];
                            $s    = $cfg ? (int) $cfg['bobot_sumatif'] : (int) $schoolConfig['bobot_sumatif'];
                            $p    = $cfg ? (int) $cfg['bobot_proyek'] : (int) $schoolConfig['bobot_proyek'];
                            $k    = $cfg ? (int) $cfg['kkm'] : (int) ($mpl['kkm'] ?? $schoolConfig['kkm']);
                            ?>
                            <tr>
                                <td><strong><?= esc($mpl['nama_mapel']) ?></strong> <small>(<?= esc($mpl['kode_mapel']) ?>)</small></td>
                                <td><span class="badge <?= $cfg ? 'badge-info' : 'badge-muted' ?>"><?= $cfg ? 'Override Mapel' : 'Default Sekolah' ?></span></td>
                                <td><?= $f ?>% / <?= $s ?>% / <?= $p ?>%</td>
                                <td><strong><?= $k ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-modal="modalKonfigurasiBobot">Tutup</button>
        </div>
    </div>
</div>

<script>
(function () {
    function bindSumValidator(selector, badgeId) {
        var inputs = document.querySelectorAll(selector);
        var badge = document.getElementById(badgeId);
        if (!inputs.length || !badge) return;

        function refresh() {
            var total = 0;
            inputs.forEach(function (inp) {
                total += parseInt(inp.value || '0', 10) || 0;
            });
            badge.textContent = 'Total: ' + total + '%';
            badge.className = 'badge ' + (total === 100 ? 'badge-success' : 'badge-danger');
        }
        inputs.forEach(function (inp) { inp.addEventListener('input', refresh); });
        refresh();
    }

    bindSumValidator('.sch-weight-input', 'schoolWeightSumBadge');
    bindSumValidator('.ovr-weight-input', 'mapelWeightSumBadge');

    var ovrSelect = document.getElementById('ovrMapelSelect');
    if (ovrSelect) {
        ovrSelect.addEventListener('change', function () {
            var opt = ovrSelect.options[ovrSelect.selectedIndex];
            if (!opt || !opt.value) return;
            document.getElementById('ovrFormatif').value = opt.dataset.f || '40';
            document.getElementById('ovrSumatif').value = opt.dataset.s || '40';
            document.getElementById('ovrProyek').value = opt.dataset.p || '20';
            document.getElementById('ovrKkm').value = opt.dataset.kkm || '75';
            document.getElementById('ovrPembulatan').value = opt.dataset.rnd || 'bulat';
            document.getElementById('ovrGayaPredikat').value = opt.dataset.pred || 'keduanya';
            document.getElementById('ovrFormatif').dispatchEvent(new Event('input'));
        });
    }
})();
</script>
<?= $this->endSection() ?>
