<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php if (empty($children)): ?>
    <div class="card">
        <div class="card-body">
            <h3>Belum Ada Anak Tertaut</h3>
            <p style="color:var(--text-muted); margin:6px 0 0;">Akun Wali Murid Anda belum ditautkan ke data siswa. Hubungi Admin Tata Usaha sekolah.</p>
        </div>
    </div>
<?php else: ?>
    <?php if (count($children) > 1): ?>
        <div class="card" style="margin-bottom:18px;">
            <div class="card-body" style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                <strong style="font-size:13.5px;">Pilih Anak (<?= count($children) ?> Terdaftar):</strong>
                <?php foreach ($children as $ch): ?>
                    <a href="<?= site_url('wali/dashboard?siswa_id=' . (int) $ch['id']) ?>"
                       class="btn btn-sm <?= (int) $ch['id'] === (int) $activeChild['id'] ? 'btn-primary' : 'btn-secondary' ?>">
                        <?= esc($ch['nama']) ?> (NIS: <?= esc($ch['nis']) ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:18px;">
        <div class="card">
            <div class="card-header"><h3>Ringkasan Akademik: <?= esc($activeChild['nama']) ?></h3></div>
            <div class="card-body table-responsive">
                <div style="font-size:13px; color:var(--text-muted); margin-bottom:10px;">
                    Kelas: <strong><?= esc($raporData['kelas']['nama_kelas'] ?? 'Belum Ditempatkan') ?></strong>
                    &bull; Rata-rata: <strong><?= $raporData['rata_rata'] ?? '-' ?></strong>
                </div>
                <table class="table">
                    <thead><tr><th>Mata Pelajaran</th><th>Nilai Akhir</th><th>Predikat</th></tr></thead>
                    <tbody>
                    <?php if (empty($raporData['nilai_mapel'])): ?>
                        <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">Belum ada nilai pada semester aktif.</td></tr>
                    <?php else: ?>
                        <?php foreach ($raporData['nilai_mapel'] as $nm): ?>
                            <tr>
                                <td><?= esc($nm['nama_mapel']) ?></td>
                                <td><strong><?= $nm['nilai_akhir'] !== null ? esc($nm['nilai_akhir']) : '-' ?></strong></td>
                                <td><span class="badge badge-info"><?= esc($nm['predikat_tampil'] ?? '-') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3>Tagihan &amp; SPP: <?= esc($activeChild['nama']) ?></h3></div>
            <div class="card-body table-responsive">
                <table class="table">
                    <thead><tr><th>Keterangan</th><th>Tagihan</th><th>Terbayar</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (empty($tagihan)): ?>
                        <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">Belum ada tagihan keuangan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($tagihan as $tg): ?>
                            <tr>
                                <td><?= esc($tg['keterangan']) ?></td>
                                <td>Rp <?= number_format((float) $tg['nominal_tagihan'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format((float) $tg['total_terbayar'], 0, ',', '.') ?></td>
                                <td>
                                    <span class="badge <?= $tg['status_pembayaran'] === 'lunas' ? 'badge-success' : ($tg['status_pembayaran'] === 'sebagian' ? 'badge-warning' : 'badge-danger') ?>">
                                        <?= esc(strtoupper((string) $tg['status_pembayaran'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
