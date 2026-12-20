<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <h3>Ekspor &amp; Portabilitas Data Penuh Milik Sekolah (UU PDP)</h3>
    </div>
    <div class="card-body">
        <p style="font-size:13.5px; color:var(--text-muted); margin-bottom:16px;">
            Seluruh data yang dikelola pada portal ini adalah hak milik penuh sekolah Anda. Gunakan tombol di bawah untuk mengunduh cadangan lengkap kapan saja (termasuk saat masa tenggang atau sebelum berhenti berlangganan).
        </p>

        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:14px;">
            <?php
            $cards = [
                ['key' => 'siswa', 'title' => 'Master Data Siswa & Kelas', 'count' => $counts['siswa'] . ' siswa'],
                ['key' => 'siswa_dapodik', 'title' => 'Template Siap Dapodik (Peserta Didik)', 'count' => $counts['siswa'] . ' siswa (kolom NIPD/NISN/Rombel)'],
                ['key' => 'guru', 'title' => 'Master Data Guru & Bank', 'count' => $counts['guru'] . ' guru'],
                ['key' => 'guru_dapodik', 'title' => 'Template Siap Dapodik (PTK / Guru)', 'count' => $counts['guru'] . ' guru'],
                ['key' => 'nilai', 'title' => 'Rekap Nilai & KKTP', 'count' => $counts['nilai'] . ' entri nilai'],
                ['key' => 'keuangan', 'title' => 'Jurnal Keuangan (SPP/OPEX/Gaji)', 'count' => $counts['keuangan'] . ' kuitansi'],
                ['key' => 'presensi', 'title' => 'Rekap Presensi Lokasi Guru', 'count' => $counts['presensi'] . ' catatan'],
            ];
            foreach ($cards as $cd):
            ?>
                <div style="border:1px solid var(--border); border-radius:12px; padding:14px; background:var(--surface-subtle);">
                    <strong style="display:block; font-size:14px; margin-bottom:4px;"><?= esc($cd['title']) ?></strong>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:12px;">Total terdata: <?= esc($cd['count']) ?></div>
                    <div style="display:flex; gap:8px;">
                        <a href="<?= site_url('admin/ekspor/unduh/' . $cd['key'] . '?format=xlsx') ?>" class="btn btn-primary btn-sm">Unduh .XLSX</a>
                        <a href="<?= site_url('admin/ekspor/unduh/' . $cd['key'] . '?format=csv') ?>" class="btn btn-secondary btn-sm">Unduh .CSV</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:20px; align-items:start;">
    <?php if (! empty($isAdmin)): ?>
        <div class="card">
            <div class="card-header"><h3>Permohonan Penghapusan / Anonimisasi Data (UU PDP)</h3></div>
            <form method="post" action="<?= site_url('admin/ekspor/pdp-request') ?>">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="pdp_type">Jenis Hak Subjek Data</label>
                            <select id="pdp_type" name="request_type" class="form-control">
                                <option value="hapus_data">Penghapusan / Anonimisasi Data</option>
                                <option value="ekspor_data">Ekspor Portabilitas Data</option>
                                <option value="koreksi_data">Koreksi Data Pribadi</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="pdp_entity">Entitas Target</label>
                            <select id="pdp_entity" name="target_entity" class="form-control">
                                <option value="ppdb_applicant">Pendaftar PPDB (Batal/Tidak Diterima)</option>
                                <option value="siswa">Siswa / Alumni</option>
                                <option value="guru">Guru / Staff</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="pdp_target_id">ID Data Target (Opsional)</label>
                            <input type="number" id="pdp_target_id" name="target_id" class="form-control" placeholder="ID pendaftar PPDB bila spesifik">
                        </div>
                        <div class="form-group">
                            <label for="pdp_req_name">Nama Pemohon (Wali / Subjek Data)</label>
                            <input type="text" id="pdp_req_name" name="requester_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="pdp_req_contact">Kontak Pemohon (WA / Email)</label>
                        <input type="text" id="pdp_req_contact" name="requester_contact" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="pdp_reason">Alasan / Referensi Permohonan</label>
                        <textarea id="pdp_reason" name="reason" rows="2" class="form-control" required minlength="5"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Catat Permohonan UU PDP</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><h3>Daftar Permohonan UU PDP &amp; Portabilitas</h3></div>
        <div class="card-body table-responsive">
            <table class="table">
                <thead><tr><th>Pemohon</th><th>Permohonan</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php if (empty($pdpRequests)): ?>
                    <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">Belum ada permohonan UU PDP.</td></tr>
                <?php else: ?>
                    <?php foreach ($pdpRequests as $pr): ?>
                        <tr>
                            <td><strong><?= esc($pr['requester_name']) ?></strong><br><small><?= esc($pr['requester_contact'] ?? '-') ?></small></td>
                            <td>
                                <span class="badge badge-info"><?= esc($pr['request_type']) ?></span>
                                <small>(<?= esc($pr['target_entity']) ?><?= ! empty($pr['target_id']) ? ' #' . (int) $pr['target_id'] : '' ?>)</small><br>
                                <small><?= esc($pr['reason']) ?></small>
                            </td>
                            <td><span class="badge <?= $pr['status'] === 'completed' ? 'badge-success' : 'badge-warning' ?>"><?= esc(strtoupper((string) $pr['status'])) ?></span></td>
                            <td>
                                <?php if (! empty($isAdmin) && $pr['status'] === 'pending'): ?>
                                    <form method="post" action="<?= site_url('admin/ekspor/pdp-eksekusi/' . (int) $pr['id']) ?>" onsubmit="return confirm('Proses dan selesaikan permohonan UU PDP ini?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-success btn-sm">Proses</button>
                                    </form>
                                <?php else: ?>
                                    <small class="text-muted"><?= esc(substr((string) ($pr['processed_at'] ?? $pr['created_at']), 0, 16)) ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
