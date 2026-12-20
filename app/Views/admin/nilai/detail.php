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
$isLocked = ! empty($periodStatus['is_locked']);
$ekskul   = $recap['ekstrakurikuler'] ?? [];
$ek0      = $ekskul[0] ?? ['nama_ekskul' => '', 'predikat' => 'Baik', 'keterangan' => ''];
$ek1      = $ekskul[1] ?? ['nama_ekskul' => '', 'predikat' => 'Baik', 'keterangan' => ''];
?>

<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:16px;">
    <a href="<?= site_url('admin/nilai?tahun_ajaran_id=' . $selectedTa) ?>" class="btn btn-secondary">&larr; Kembali ke Rekap Per Siswa</a>
    <div class="toolbar">
        <a href="<?= site_url('admin/siswa/edit/' . (int) $siswa['id']) ?>" class="btn btn-secondary">Biodata Siswa</a>
        <a href="<?= site_url('admin/nilai/siswa/' . (int) $siswa['id'] . '/cetak?tahun_ajaran_id=' . (int) $selectedTa) ?>" target="_blank" rel="noopener" class="btn btn-primary">
            Cetak Rapor PDF A4
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body" style="display:flex; flex-wrap:wrap; gap:20px; align-items:center;">
        <img
            src="<?= site_url('media/siswa/' . (int) $siswa['id']) ?>?v=<?= esc(urlencode((string) ($siswa['updated_at'] ?? '1'))) ?>"
            alt="Foto <?= esc($siswa['nama']) ?>"
            style="width:76px; height:76px; object-fit:cover; border-radius:12px; border:1px solid var(--border); background:var(--surface-subtle);"
        >
        <div style="flex:1; min-width:220px;">
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                <h3 style="margin:0; font-size:18px;"><?= esc($siswa['nama']) ?></h3>
                <span class="badge <?= $isLocked ? 'badge-success' : 'badge-warning' ?>">
                    <?= $isLocked ? 'Periode Final' : 'Periode Draft' ?>
                </span>
            </div>
            <div style="color:var(--text-muted); font-size:13px;">
                NIS: <strong><?= esc($siswa['nis']) ?></strong> &bull;
                Kelas: <strong><?= esc($kelasAktif['nama_kelas'] ?? 'Belum ditempatkan') ?></strong> &bull;
                Wali Kelas: <?= esc($kelasAktif['wali_kelas'] ?? '-') ?>
            </div>
        </div>
        <div style="display:flex; gap:16px; flex-wrap:wrap;">
            <div>
                <div class="stat-label">Mapel Dinilai</div>
                <div style="font-size:20px; font-weight:700;"><?= (int) $jumlahMapel ?></div>
            </div>
            <div>
                <div class="stat-label">Rata-Rata</div>
                <div style="font-size:20px; font-weight:700; color:var(--primary);"><?= $rataRata !== null ? esc(number_format($rataRata, 2)) : '-' ?></div>
            </div>
            <div>
                <div class="stat-label">Tertinggi</div>
                <div style="font-size:20px; font-weight:700; color:var(--success);"><?= $tertinggi !== null ? esc(number_format($tertinggi, 2)) : '-' ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Semua Nilai Mata Pelajaran &amp; Deskripsi Capaian</h3>
        <form method="get" action="<?= site_url('admin/nilai/siswa/' . (int) $siswa['id']) ?>" class="filter-form">
            <select name="tahun_ajaran_id" class="form-control form-control-inline">
                <option value="0">Semua Tahun Ajaran</option>
                <?php foreach ($tahunAjaranList as $ta): ?>
                    <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                        <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                        <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Formatif</th>
                    <th>Sumatif</th>
                    <th>Proyek</th>
                    <th>Nilai Akhir</th>
                    <th>Predikat</th>
                    <th>Status</th>
                    <th>Deskripsi Capaian &amp; Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($nilaiList === []): ?>
                    <tr>
                        <td colspan="10" class="empty-state">Belum ada nilai yang diinput untuk siswa ini pada tahun ajaran terpilih.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($nilaiList as $row): ?>
                        <?php
                        $f = $row['nilai_formatif'] ?? $row['nilai_tugas'];
                        $s = $row['nilai_sumatif'] ?? ($row['nilai_uas'] ?? $row['nilai_uts']);
                        $p = $row['nilai_proyek'] ?? null;
                        $missing = $row['missing_components'] ?? [];
                        $isLengkap = ($missing === []) && ((int) ($row['is_lengkap'] ?? 0) === 1);
                        ?>
                        <tr>
                            <td><?= esc($row['ta_nama'] . ' (' . ucfirst($row['ta_semester']) . ')') ?></td>
                            <td>
                                <code><?= esc($row['kode_mapel']) ?></code><br>
                                <strong><?= esc($row['nama_mapel']) ?></strong>
                            </td>
                            <td><?= esc($row['nama_guru'] ?? '-') ?></td>
                            <td><?= $f !== null ? esc(number_format((float) $f, 1)) : '-' ?></td>
                            <td><?= $s !== null ? esc(number_format((float) $s, 1)) : '-' ?></td>
                            <td><?= $p !== null ? esc(number_format((float) $p, 1)) : '-' ?></td>
                            <td><strong><?= $row['nilai_akhir'] !== null ? esc(number_format((float) $row['nilai_akhir'], 2)) : '-' ?></strong></td>
                            <td>
                                <span class="badge <?= $predBadge($row['predikat']) ?>">
                                    <?= esc($row['predikat'] ?? '-') ?>
                                    <?= ! empty($row['predikat_label']) ? ' (' . esc($row['predikat_label']) . ')' : '' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $isLengkap ? 'badge-success' : 'badge-warning' ?>">
                                    <?= $isLengkap ? 'Lengkap' : 'Belum Lengkap' ?>
                                </span>
                            </td>
                            <td style="max-width:280px;">
                                <?php if (! empty($row['deskripsi_keunggulan'])): ?>
                                    <div><small style="color:#047857; font-weight:600;">Unggul:</small> <small><?= esc($row['deskripsi_keunggulan']) ?></small></div>
                                <?php endif; ?>
                                <?php if (! empty($row['deskripsi_peningkatan'])): ?>
                                    <div><small style="color:#b45309; font-weight:600;">Peningkatan:</small> <small><?= esc($row['deskripsi_peningkatan']) ?></small></div>
                                <?php endif; ?>
                                <?php if (empty($row['deskripsi_keunggulan']) && empty($row['deskripsi_peningkatan'])): ?>
                                    <small><?= esc($row['catatan'] ?? '-') ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($selectedTa > 0 && $recap !== null): ?>
<div class="card">
    <div class="card-header">
        <h3>Kehadiran, Sikap, Ekstrakurikuler &amp; Catatan Wali Kelas</h3>
        <span class="badge <?= $isLocked ? 'badge-success' : 'badge-info' ?>">
            <?= $isLocked ? 'Terkunci (Final)' : 'Dapat Diperbarui' ?>
        </span>
    </div>
    <div class="card-body">
        <form method="post" action="<?= site_url('admin/nilai/siswa/' . (int) $siswa['id'] . '/recap') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="tahun_ajaran_id" value="<?= (int) $selectedTa ?>">
            <input type="hidden" name="kelas_id" value="<?= (int) ($kelasAktif['kelas_id'] ?? 0) ?>">

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:12px; margin-bottom:14px;">
                <div>
                    <label style="font-size:12px; font-weight:600;">Sakit (hari)</label>
                    <input type="number" name="sakit" class="form-control" min="0" value="<?= (int) $recap['sakit'] ?>" <?= $isLocked ? 'disabled' : '' ?>>
                </div>
                <div>
                    <label style="font-size:12px; font-weight:600;">Izin (hari)</label>
                    <input type="number" name="izin" class="form-control" min="0" value="<?= (int) $recap['izin'] ?>" <?= $isLocked ? 'disabled' : '' ?>>
                </div>
                <div>
                    <label style="font-size:12px; font-weight:600;">Tanpa Keterangan</label>
                    <input type="number" name="tanpa_keterangan" class="form-control" min="0" value="<?= (int) $recap['tanpa_keterangan'] ?>" <?= $isLocked ? 'disabled' : '' ?>>
                </div>
                <div>
                    <label style="font-size:12px; font-weight:600;">Sikap Spiritual</label>
                    <select name="sikap_spiritual" class="form-control" <?= $isLocked ? 'disabled' : '' ?>>
                        <?php foreach (['Sangat Baik', 'Baik', 'Cukup', 'Perlu Bimbingan'] as $opt): ?>
                            <option value="<?= esc($opt) ?>" <?= ($recap['sikap_spiritual'] ?? 'Baik') === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="font-size:12px; font-weight:600;">Sikap Sosial</label>
                    <select name="sikap_sosial" class="form-control" <?= $isLocked ? 'disabled' : '' ?>>
                        <?php foreach (['Sangat Baik', 'Baik', 'Cukup', 'Perlu Bimbingan'] as $opt): ?>
                            <option value="<?= esc($opt) ?>" <?= ($recap['sikap_sosial'] ?? 'Baik') === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:12px; margin-bottom:14px;">
                <div>
                    <label style="font-size:12px; font-weight:600;">Ekstrakurikuler 1</label>
                    <div style="display:flex; gap:8px; margin-bottom:6px;">
                        <input type="text" name="ekstrakurikuler[0][nama_ekskul]" class="form-control" placeholder="cth: Pramuka" value="<?= esc((string) ($ek0['nama_ekskul'] ?? '')) ?>" <?= $isLocked ? 'disabled' : '' ?>>
                        <select name="ekstrakurikuler[0][predikat]" class="form-control" style="max-width:140px;" <?= $isLocked ? 'disabled' : '' ?>>
                            <?php foreach (['Sangat Baik', 'Baik', 'Cukup', 'Kurang'] as $po): ?>
                                <option value="<?= esc($po) ?>" <?= ($ek0['predikat'] ?? 'Baik') === $po ? 'selected' : '' ?>><?= esc($po) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <input type="text" name="ekstrakurikuler[0][keterangan]" class="form-control" placeholder="Keterangan capaian ekskul 1..." value="<?= esc((string) ($ek0['keterangan'] ?? '')) ?>" <?= $isLocked ? 'disabled' : '' ?>>
                </div>
                <div>
                    <label style="font-size:12px; font-weight:600;">Ekstrakurikuler 2 (Opsional)</label>
                    <div style="display:flex; gap:8px; margin-bottom:6px;">
                        <input type="text" name="ekstrakurikuler[1][nama_ekskul]" class="form-control" placeholder="cth: Futsal / Karya Ilmiah" value="<?= esc((string) ($ek1['nama_ekskul'] ?? '')) ?>" <?= $isLocked ? 'disabled' : '' ?>>
                        <select name="ekstrakurikuler[1][predikat]" class="form-control" style="max-width:140px;" <?= $isLocked ? 'disabled' : '' ?>>
                            <?php foreach (['Sangat Baik', 'Baik', 'Cukup', 'Kurang'] as $po): ?>
                                <option value="<?= esc($po) ?>" <?= ($ek1['predikat'] ?? 'Baik') === $po ? 'selected' : '' ?>><?= esc($po) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <input type="text" name="ekstrakurikuler[1][keterangan]" class="form-control" placeholder="Keterangan capaian ekskul 2..." value="<?= esc((string) ($ek1['keterangan'] ?? '')) ?>" <?= $isLocked ? 'disabled' : '' ?>>
                </div>
            </div>

            <div style="margin-bottom:14px;">
                <label style="font-size:12px; font-weight:600;">Kokurikuler / Penguatan Profil Lulusan (P5)</label>
                <textarea name="kokurikuler" class="form-control" rows="2" placeholder="Pada semester ini, ananda menunjukkan capaian yang baik dalam penguatan profil lulusan..." <?= $isLocked ? 'disabled' : '' ?>><?= esc($recap['kokurikuler'] ?? '') ?></textarea>
            </div>

            <div style="display:grid; grid-template-columns:2fr 1fr; gap:12px; margin-bottom:14px;">
                <div>
                    <label style="font-size:12px; font-weight:600;">Catatan Wali Kelas</label>
                    <textarea name="catatan_wali_kelas" class="form-control" rows="2" placeholder="Catatan pembinaan dan perkembangan siswa..." <?= $isLocked ? 'disabled' : '' ?>><?= esc($recap['catatan_wali_kelas']) ?></textarea>
                </div>
                <div>
                    <label style="font-size:12px; font-weight:600;">Keputusan Periode</label>
                    <input type="text" name="keputusan_periode" class="form-control" placeholder="cth: Naik ke Kelas VIII" value="<?= esc($recap['keputusan_periode']) ?>" <?= $isLocked ? 'disabled' : '' ?>>
                </div>
            </div>

            <div style="margin-bottom:14px;">
                <label style="font-size:12px; font-weight:600;">Tanggapan Orang Tua / Wali Murid (Opsional — dikosongkan untuk ditulis tangan di kertas)</label>
                <textarea name="tanggapan_ortu" class="form-control" rows="2" placeholder="Kosongkan bila diisi langsung secara tertulis oleh orang tua pada lembar rapor..." <?= $isLocked ? 'disabled' : '' ?>><?= esc($recap['tanggapan_ortu'] ?? '') ?></textarea>
            </div>

            <?php if (! $isLocked): ?>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Rekap Sikap &amp; Kehadiran</button>
            <?php endif; ?>
        </form>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
