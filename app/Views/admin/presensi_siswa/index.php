<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Siswa Kelas</div>
        <div class="stat-value"><?= (int) ($counts['total'] ?? 0) ?></div>
        <div class="stat-sub">Belum diabsen: <?= (int) ($counts['belum'] ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Hadir &amp; Terlambat</div>
        <div class="stat-value" style="color:var(--success);"><?= (int) ($counts['hadir'] ?? 0) + (int) ($counts['terlambat'] ?? 0) ?></div>
        <div class="stat-sub">Hadir: <?= (int) ($counts['hadir'] ?? 0) ?> &bull; Terlambat: <?= (int) ($counts['terlambat'] ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Izin &amp; Sakit</div>
        <div class="stat-value" style="color:#d97706;"><?= (int) ($counts['izin'] ?? 0) + (int) ($counts['sakit'] ?? 0) ?></div>
        <div class="stat-sub">Izin: <?= (int) ($counts['izin'] ?? 0) ?> &bull; Sakit: <?= (int) ($counts['sakit'] ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Tanpa Keterangan (Alpa)</div>
        <div class="stat-value" style="color:var(--danger);"><?= (int) ($counts['alpa'] ?? 0) ?></div>
        <div class="stat-sub">Tanggal: <?= esc($tanggal) ?></div>
    </div>
</div>

<!-- Scanner QR Kartu Pelajar (Kamera HP/Laptop + Input Manual NIS/Token) -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3>Scan QR Kartu Pelajar (Nol Biaya Mesin Fingerprint)</h3>
            <small style="color:var(--text-muted);">Arahkan QR Kartu Pelajar ke kamera HP/laptop atau ketik NIS lalu tekan Enter.</small>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" id="btnStartQrCamera" class="btn btn-primary btn-sm">Buka Kamera Scan QR</button>
            <button type="button" id="btnStopQrCamera" class="btn btn-outline-danger btn-sm" style="display:none;">Tutup Kamera</button>
            <?php if (! empty($rekapUrl)): ?>
                <a href="<?= esc($rekapUrl) ?>" class="btn btn-secondary btn-sm">Rekap Bulanan 1 Kelas</a>
            <?php endif; ?>
            <?php if (! empty($kartuUrl)): ?>
                <a href="<?= esc($kartuUrl) ?>" target="_blank" class="btn btn-secondary btn-sm">Cetak Kartu Pelajar QR</a>
            <?php endif; ?>
            <?php if (! empty($kartuUjianUrl)): ?>
                <a href="<?= esc($kartuUjianUrl) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Cetak Kartu Ujian</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:16px; align-items:start;">
            <div>
                <div id="qrReaderWrap" style="display:none; max-width:340px; border:1px solid var(--border); border-radius:12px; overflow:hidden; margin-bottom:10px;">
                    <div id="qrReader" style="width:100%;"></div>
                </div>
                <form id="manualScanForm" style="display:flex; gap:8px; align-items:center;">
                    <input type="text" id="manualQrCode" class="form-control" placeholder="Scan / Ketik NIS atau kode QR ANJANA-STD-..." autocomplete="off">
                    <button type="submit" class="btn btn-success btn-sm" style="white-space:nowrap;">Catat Hadir</button>
                </form>
            </div>
            <div>
                <div id="scanFeedback" style="padding:12px; border-radius:10px; border:1px dashed var(--border); font-size:13px; color:var(--text-muted); background:var(--surface-subtle);">
                    Siap memindai presensi tanggal <strong><?= esc($tanggal) ?></strong>. Hasil scan akan tercatat otomatis.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Checklist Presensi Kelas -->
<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <form method="get" action="<?= esc($filterUrl) ?>" class="filter-form">
            <select name="kelas_id" class="form-control form-control-inline" onchange="this.form.submit()">
                <?php if ($kelasList === []): ?>
                    <option value="0">-- Belum Ada Kelas --</option>
                <?php else: ?>
                    <?php foreach ($kelasList as $k): ?>
                        <option value="<?= (int) $k['id'] ?>" <?= $selectedKelasId === (int) $k['id'] ? 'selected' : '' ?>><?= esc($k['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <input type="date" name="tanggal" class="form-control form-control-inline" value="<?= esc($tanggal) ?>" onchange="this.form.submit()">
            <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
        </form>
        <?php if ($students !== []): ?>
            <button type="button" id="btnAllHadir" class="btn btn-outline-primary btn-sm">Tandai Semua Hadir</button>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= esc($saveUrl) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="kelas_id" value="<?= (int) $selectedKelasId ?>">
        <input type="hidden" name="tanggal" value="<?= esc($tanggal) ?>">
        <div class="table-responsive">
            <table class="table">
                <thead>
                <tr>
                    <th style="width:45px;">No</th>
                    <th>NIS &amp; Nama Siswa</th>
                    <th>Status Kehadiran</th>
                    <th>Jam &amp; Metode</th>
                    <th>Catatan</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($students === []): ?>
                    <tr><td colspan="5" class="empty-state">Tidak ada siswa aktif di kelas ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $idx => $st): ?>
                        <?php
                        $sid = (int) $st['siswa_id'];
                        $cur = (string) ($st['presensi_status'] ?: 'hadir');
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <strong><?= esc($st['nama']) ?></strong><br>
                                <small style="color:var(--text-muted);">NIS: <code><?= esc($st['nis']) ?></code></small>
                            </td>
                            <td>
                                <select name="status[<?= $sid ?>]" class="form-control js-att-status" style="max-width:165px;">
                                    <?php foreach (['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'] as $sVal => $sLbl): ?>
                                        <option value="<?= $sVal ?>" <?= $cur === $sVal ? 'selected' : '' ?>><?= $sLbl ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td style="font-size:12.5px;">
                                <?php if (! empty($st['presensi_status'])): ?>
                                    <span class="badge <?= in_array($st['presensi_status'], ['hadir', 'terlambat'], true) ? 'badge-success' : 'badge-warning' ?>">
                                        <?= esc(strtoupper((string) $st['presensi_status'])) ?>
                                    </span>
                                    <?= ! empty($st['jam_masuk']) ? esc(substr((string) $st['jam_masuk'], 0, 5)) : '' ?>
                                    <br><small style="color:var(--text-muted);"><?= esc($st['metode'] ?? 'manual') ?></small>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);">Belum dicatat</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <input type="text" name="catatan[<?= $sid ?>]" class="form-control" value="<?= esc($st['catatan'] ?? '') ?>" placeholder="Keterangan opsional...">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($students !== []): ?>
            <div class="card-body" style="border-top:1px solid var(--border); display:flex; justify-content:flex-end;">
                <button type="submit" class="btn btn-primary">Simpan Presensi Kelas</button>
            </div>
        <?php endif; ?>
    </form>
</div>

<!-- Antrean Pengajuan Izin / Sakit Online dari Portal Wali & Siswa -->
<div class="card" id="izin-online" style="margin-top:20px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
        <div>
            <h3>Persetujuan Izin / Sakit Online Orang Tua &amp; Siswa</h3>
            <small style="color:var(--text-muted);">Begitu disetujui, status Izin/Sakit otomatis tercatat pada presensi harian &amp; rekap Rapor KKTP siswa.</small>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Siswa</th>
                <th>Jenis &amp; Tanggal</th>
                <th>Alasan &amp; Lampiran</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($izinQueue)): ?>
                <tr><td colspan="5" class="empty-state">Belum ada pengajuan izin atau sakit online dari portal wali/siswa.</td></tr>
            <?php else: ?>
                <?php foreach ($izinQueue as $iz): ?>
                    <?php $stIz = (string) ($iz['status'] ?? 'pending'); ?>
                    <tr>
                        <td>
                            <strong><?= esc($iz['nama_siswa']) ?></strong><br>
                            <small style="color:var(--text-muted);">NIS: <code><?= esc($iz['nis']) ?></code> &bull; via <?= esc($iz['submitted_role'] === 'siswa' ? 'Portal Siswa' : 'Portal Wali') ?></small>
                        </td>
                        <td>
                            <span class="badge <?= $iz['jenis'] === 'sakit' ? 'badge-warning' : 'badge-info' ?>"><?= esc(strtoupper((string) $iz['jenis'])) ?></span><br>
                            <small><?= esc($iz['tanggal_mulai']) ?><?= $iz['tanggal_selesai'] !== $iz['tanggal_mulai'] ? ' s.d. ' . esc($iz['tanggal_selesai']) : '' ?></small>
                        </td>
                        <td>
                            <div style="font-size:13px;"><?= esc($iz['alasan']) ?></div>
                            <?php if (! empty($iz['lampiran_path'])): ?>
                                <a href="<?= site_url('media/izin-siswa/' . (int) $iz['id']) ?>" target="_blank" class="btn btn-outline-primary btn-sm" style="margin-top:5px;">Lihat Surat / Foto</a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $stIz === 'approved' ? 'badge-success' : ($stIz === 'rejected' ? 'badge-danger' : 'badge-warning') ?>">
                                <?= esc(strtoupper($stIz)) ?>
                            </span>
                            <?php if (! empty($iz['catatan_reviewer'])): ?>
                                <br><small style="color:var(--text-muted);"><?= esc($iz['catatan_reviewer']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($stIz === 'pending' && ! empty($izinReviewBaseUrl)): ?>
                                <form method="post" action="<?= esc(rtrim((string) $izinReviewBaseUrl, '/') . '/' . (int) $iz['id']) ?>" style="display:flex; flex-wrap:wrap; gap:6px;">
                                    <?= csrf_field() ?>
                                    <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm">Setujui &amp; Sync</button>
                                    <button type="submit" name="decision" value="rejected" class="btn btn-outline-danger btn-sm">Tolak</button>
                                </form>
                            <?php else: ?>
                                <small style="color:var(--text-muted);"><?= esc(! empty($iz['reviewed_at']) ? substr((string) $iz['reviewed_at'], 0, 16) : '-') ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
    document.getElementById('btnAllHadir')?.addEventListener('click', function () {
        document.querySelectorAll('.js-att-status').forEach(function (sel) { sel.value = 'hadir'; });
    });

    var scanUrl   = <?= json_encode($scanUrl) ?>;
    var tanggal   = <?= json_encode($tanggal) ?>;
    var csrfName  = document.querySelector('meta[name="csrf-token-name"]')?.content || 'csrf_test_name';
    var csrfHash  = document.querySelector('meta[name="csrf-token"]')?.content || '';
    var fb        = document.getElementById('scanFeedback');
    var lastCode  = '';
    var lastTs    = 0;
    var qrScanner = null;

    function syncCsrf(newHash) {
        if (!newHash) return;
        csrfHash = newHash;
        var m = document.querySelector('meta[name="csrf-token"]');
        if (m) m.content = newHash;
        document.querySelectorAll('input[name="' + csrfName + '"]').forEach(function (el) { el.value = newHash; });
    }

    function sendScan(code) {
        code = (code || '').trim();
        if (!code) return;
        var body = new URLSearchParams();
        body.append('code', code);
        body.append('tanggal', tanggal);
        body.append(csrfName, csrfHash);

        fetch(scanUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: body.toString()
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (res.csrf_hash) syncCsrf(res.csrf_hash);
            if (!fb) return;
            fb.style.background = res.ok ? '#ECFDF5' : '#FEF2F2';
            fb.style.borderColor = res.ok ? '#6EE7B7' : '#FCA5A5';
            fb.style.color = res.ok ? '#065F46' : '#991B1B';
            fb.textContent = (res.ok ? '✓ ' : '✗ ') + (res.message || 'Selesai.');
        })
        .catch(function () {
            if (fb) {
                fb.style.background = '#FEF2F2';
                fb.style.color = '#991B1B';
                fb.textContent = 'Gagal menghubungi server presensi.';
            }
        });
    }

    document.getElementById('manualScanForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        var inp = document.getElementById('manualQrCode');
        if (!inp) return;
        sendScan(inp.value);
        inp.value = '';
        inp.focus();
    });

    var btnStart = document.getElementById('btnStartQrCamera');
    var btnStop  = document.getElementById('btnStopQrCamera');
    var wrap     = document.getElementById('qrReaderWrap');

    btnStart?.addEventListener('click', function () {
        if (typeof Html5Qrcode === 'undefined') {
            if (fb) fb.textContent = 'Library kamera QR gagal dimuat (gunakan input NIS manual di sebelah).';
            return;
        }
        wrap.style.display = 'block';
        btnStart.style.display = 'none';
        btnStop.style.display = 'inline-block';
        qrScanner = new Html5Qrcode('qrReader');
        qrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 220, height: 220 } },
            function (decodedText) {
                var now = Date.now();
                if (decodedText === lastCode && now - lastTs < 3500) return;
                lastCode = decodedText;
                lastTs = now;
                sendScan(decodedText);
            },
            function () {}
        ).catch(function (err) {
            if (fb) fb.textContent = 'Kamera tidak dapat diakses: ' + err;
        });
    });

    btnStop?.addEventListener('click', function () {
        if (qrScanner) {
            qrScanner.stop().then(function () { qrScanner.clear(); }).catch(function () {});
        }
        wrap.style.display = 'none';
        btnStart.style.display = 'inline-block';
        btnStop.style.display = 'none';
    });
})();
</script>
<?= $this->endSection() ?>
