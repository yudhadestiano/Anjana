<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card" style="margin-bottom:18px; border:1px solid #93c5fd; background:linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);">
    <div class="card-body" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; padding:14px 18px;">
        <div>
            <strong style="font-size:15px; color:#1e3a8a;">Siap Rapat Pengurus Yayasan / Evaluasi Bulanan?</strong>
            <div style="font-size:13px; color:#475569;">Unduh ringkasan eksekutif 1 halaman A4 (Kas SPP, Tunggakan, Gaji, OPEX, Kehadiran &amp; Poin Kesiswaan) dalam sekali klik.</div>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <a href="<?= site_url('eksekutif/laporan/cetak') ?>" target="_blank" class="btn btn-primary btn-sm">Cetak Laporan Eksekutif Yayasan (PDF A4) &nearr;</a>
            <a href="<?= site_url('admin/kesiswaan') ?>" class="btn btn-secondary btn-sm">Pantau Kesiswaan &amp; BK</a>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:20px;">
    <div class="card"><div class="card-body">
        <div style="font-size:12.5px; color:var(--text-muted);">Civitas Aktif</div>
        <strong style="font-size:22px;"><?= (int) $totalSiswaAktif ?> Siswa &bull; <?= (int) $totalGuruAktif ?> Guru</strong>
        <div style="font-size:12px; color:var(--text-muted); margin-top:4px;"><?= (int) $totalKelas ?> rombel pada <?= esc($tahunAktif['nama'] ?? '-') ?></div>
    </div></div>

    <div class="card"><div class="card-body">
        <div style="font-size:12.5px; color:var(--text-muted);">Penerimaan Kas (Verified)</div>
        <strong style="font-size:21px; color:#15803d;">Rp <?= number_format((float) $totalMasuk, 0, ',', '.') ?></strong>
        <div style="font-size:12px; color:#b45309; margin-top:4px;">Piutang SPP: Rp <?= number_format((float) $totalTunggak, 0, ',', '.') ?></div>
    </div></div>

    <div class="card"><div class="card-body">
        <div style="font-size:12.5px; color:var(--text-muted);">Pengeluaran &amp; Penggajian</div>
        <strong style="font-size:21px; color:#dc2626;">Rp <?= number_format((float) ($totalKeluar + $totalGaji), 0, ',', '.') ?></strong>
        <div style="font-size:12px; color:var(--text-muted); margin-top:4px;">OPEX/CAPEX: Rp <?= number_format((float) $totalKeluar, 0, ',', '.') ?> &bull; Gaji: Rp <?= number_format((float) $totalGaji, 0, ',', '.') ?></div>
    </div></div>

    <div class="card"><div class="card-body">
        <div style="font-size:12.5px; color:var(--text-muted);">PPDB, Nilai &amp; Presensi Guru</div>
        <strong style="font-size:20px;"><?= (int) $ppdbAccepted ?>/<?= (int) $ppdbTotal ?> PPDB &bull; <?= $rataNilai !== null ? $rataNilai : '-' ?> Avg</strong>
        <div style="font-size:12px; color:var(--text-muted); margin-top:4px;">Presensi Guru Bulan Ini: <?= (int) $hadirBulan ?> kehadiran</div>
    </div></div>
</div>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:20px;">
    <div class="card">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
            <h3>Menunggu Persetujuan Izin / Dinas Luar Guru</h3>
            <a href="<?= site_url('admin/presensi-guru') ?>" class="btn btn-secondary btn-sm">Lihat Rekap Lengkap</a>
        </div>
        <div class="card-body table-responsive">
            <table class="table">
                <thead><tr><th>Guru</th><th>Jenis &amp; Tanggal</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php if (empty($izinPending)): ?>
                    <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">Tidak ada pengajuan izin yang menunggu.</td></tr>
                <?php else: ?>
                    <?php foreach ($izinPending as $iz): ?>
                        <tr>
                            <td><strong><?= esc($iz['nama_guru']) ?></strong><br><small><?= esc($iz['alasan']) ?></small></td>
                            <td><span class="badge badge-info"><?= esc(strtoupper(str_replace('_', ' ', (string) $iz['jenis']))) ?></span><br><small><?= esc($iz['tanggal_mulai']) ?> s.d. <?= esc($iz['tanggal_selesai']) ?></small></td>
                            <td>
                                <?php if ($role === 'kepala_sekolah'): ?>
                                    <form method="post" action="<?= site_url('admin/presensi-guru/izin/' . (int) $iz['id']) ?>" style="display:flex; gap:6px;">
                                        <?= csrf_field() ?>
                                        <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm">Setujui</button>
                                        <button type="submit" name="decision" value="rejected" class="btn btn-outline-danger btn-sm">Tolak</button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge badge-warning">Pending (Kepsek/Admin)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Jejak Audit Aktivitas Sekolah Terbaru</h3></div>
        <div class="card-body table-responsive">
            <table class="table">
                <thead><tr><th>Waktu</th><th>Aktor</th><th>Aktivitas</th></tr></thead>
                <tbody>
                <?php if (empty($auditLogs)): ?>
                    <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">Belum ada catatan audit aktivitas.</td></tr>
                <?php else: ?>
                    <?php foreach ($auditLogs as $al): ?>
                        <tr>
                            <td><small><?= esc(substr((string) $al['created_at'], 0, 16)) ?></small></td>
                            <td><span class="badge badge-muted"><?= esc($al['actor_role'] ?? 'system') ?></span></td>
                            <td><small><?= esc($al['summary']) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
