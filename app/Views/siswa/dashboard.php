<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Tahun Ajaran Aktif</div>
        <div class="stat-value" style="font-size: 20px;">
            <?= $tahunAktif ? esc($tahunAktif['nama'] . ' (' . ucfirst($tahunAktif['semester']) . ')') : 'Belum diatur' ?>
        </div>
        <div class="stat-sub">Periode akademik berjalan</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">NIS / NISN</div>
        <div class="stat-value" style="font-size: 20px;"><?= esc($siswa['nis'] ?? '-') ?></div>
        <div class="stat-sub">NISN: <?= esc($siswa['nisn'] ?? '-') ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Kelas Saat Ini</div>
        <div class="stat-value" style="font-size: 22px;"><?= esc($kelasAktif['nama_kelas'] ?? 'Belum ditempatkan') ?></div>
        <div class="stat-sub">Wali Kelas: <?= esc($kelasAktif['wali_kelas'] ?? '-') ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Jadwal Pelajaran</div>
        <div class="stat-value" style="font-size: 18px;"><a href="<?= site_url('siswa/jadwal') ?>">Lihat Jadwal &rarr;</a></div>
        <div class="stat-sub">Senin s/d Jumat</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Nilai Akademik</div>
        <div class="stat-value" style="font-size: 18px;"><a href="<?= site_url('siswa/nilai') ?>">Lihat Nilai &rarr;</a></div>
        <div class="stat-sub">Tugas, UTS, UAS &amp; Predikat</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Tagihan &amp; SPP</div>
        <div class="stat-value" style="font-size: 18px;"><a href="<?= site_url('siswa/pembayaran') ?>">Cek Status &rarr;</a></div>
        <div class="stat-sub">Uang masuk &amp; SPP bulanan</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Data Pribadi Siswa</h3>
        <a href="<?= site_url('siswa/pembayaran') ?>" class="btn btn-primary btn-sm">Lihat Tagihan &amp; Pembayaran</a>
    </div>
    <div class="card-body">
        <?php if (! $siswa): ?>
            <p class="empty-state">Akun login Anda belum tertaut ke data profil siswa.</p>
        <?php else: ?>
            <div style="display:flex; flex-wrap:wrap; gap:24px; align-items:flex-start;">
                <div style="text-align:center;">
                    <img
                        src="<?= site_url('media/siswa/' . (int) $siswa['id']) ?>?v=<?= esc(urlencode((string) ($siswa['updated_at'] ?? '1'))) ?>"
                        alt="Foto <?= esc($siswa['nama']) ?>"
                        style="width:140px; height:140px; object-fit:cover; border-radius:14px; border:2px solid var(--border); background:var(--surface-subtle);"
                    >
                </div>
                <div style="flex:1; min-width:260px;">
                    <div class="form-row">
                        <div style="margin-bottom:10px;"><strong>Nama Lengkap:</strong><br><?= esc($siswa['nama']) ?></div>
                        <div style="margin-bottom:10px;"><strong>Jenis Kelamin:</strong><br><?= $siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
                        <div style="margin-bottom:10px;"><strong>Tempat, Tanggal Lahir:</strong><br><?= esc($siswa['tempat_lahir'] ?? '-') ?><?= ! empty($siswa['tanggal_lahir']) ? ', ' . esc($siswa['tanggal_lahir']) : '' ?></div>
                        <div style="margin-bottom:10px;"><strong>Agama:</strong><br><?= esc($siswa['agama'] ?? '-') ?></div>
                        <div style="margin-bottom:10px;"><strong>Status:</strong><br><span class="badge badge-success"><?= esc($siswa['status']) ?></span></div>
                        <div style="margin-bottom:10px;"><strong>Orang Tua / Wali:</strong><br><?= esc($siswa['nama_ortu'] ?? '-') ?></div>
                        <div style="margin-bottom:10px;"><strong>No. HP Orang Tua:</strong><br><?= esc($siswa['no_hp_ortu'] ?? '-') ?></div>
                        <div style="margin-bottom:10px;"><strong>Email Orang Tua:</strong><br><?= esc($siswa['email_ortu'] ?? '-') ?></div>
                    </div>
                    <div style="margin-top:6px;">
                        <strong>Alamat:</strong><br>
                        <?= esc($siswa['alamat'] ?? '-') ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Jadwal Pelajaran (Senin–Jumat)</h3>
        <a href="<?= site_url('siswa/jadwal') ?>" class="btn btn-secondary btn-sm">Lihat Jadwal Lengkap &rarr;</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Hari</th>
                    <th>Waktu</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Ruangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($jadwalKelas)): ?>
                    <tr>
                        <td colspan="5" class="empty-state">Belum ada jadwal pelajaran pada tahun ajaran aktif.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($jadwalKelas as $jd): ?>
                        <tr>
                            <td><span class="badge badge-info"><?= esc(nama_hari_jadwal((int) $jd['hari'])) ?></span></td>
                            <td><strong><?= esc(format_jam_jadwal($jd['jam_mulai']) . ' – ' . format_jam_jadwal($jd['jam_selesai'])) ?></strong></td>
                            <td><?= esc($jd['nama_mapel']) ?></td>
                            <td><?= esc($jd['nama_guru']) ?></td>
                            <td><?= esc(! empty($jd['ruangan']) ? $jd['ruangan'] : '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
