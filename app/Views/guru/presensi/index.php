<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap:18px; margin-bottom:20px;">
    <div class="card">
        <div class="card-header"><h3>Absen Lokasi Hari Ini (<?= esc($today) ?>)</h3></div>
        <div class="card-body">
            <?php if ($school['latitude'] === null || $school['longitude'] === null): ?>
                <div class="alert alert-warning" style="margin:0;">
                    Titik koordinat GPS sekolah belum diatur oleh Admin di <strong>Profil Sekolah</strong>.
                </div>
            <?php else: ?>
                <div style="font-size:13px; color:var(--text-muted); margin-bottom:12px;">
                    Titik Sekolah: <code><?= esc($school['latitude']) ?>, <?= esc($school['longitude']) ?></code>
                    &bull; Radius: <strong><?= (int) ($school['radius_meter'] ?? 150) ?> m</strong>
                    &bull; Masuk Maks: <strong><?= esc($school['jam_masuk_guru'] ?? '07:00') ?></strong>
                </div>

                <div id="gpsStatusBox" style="padding:10px 12px; border-radius:10px; background:var(--surface-subtle); border:1px solid var(--border); font-size:13px; margin-bottom:12px;">
                    Klik tombol ambil lokasi untuk memeriksa jarak Anda terhadap radius sekolah.
                </div>

                <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                    <button type="button" id="btnFetchGps" class="btn btn-secondary btn-sm">Cek Lokasi GPS Saya</button>

                    <?php if (empty($todayRow['jam_masuk'])): ?>
                        <form method="post" action="<?= site_url('guru/presensi/clock') ?>" id="formCheckIn">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="checkin">
                            <input type="hidden" name="latitude" class="js-lat">
                            <input type="hidden" name="longitude" class="js-lng">
                            <input type="hidden" name="accuracy" class="js-acc">
                            <input type="hidden" name="is_mock_detected" class="js-mock" value="0">
                            <button type="submit" class="btn btn-primary btn-sm js-clock-btn" disabled>Absen Masuk Sekarang</button>
                        </form>
                    <?php elseif (empty($todayRow['jam_pulang'])): ?>
                        <span class="badge badge-success">Masuk: <?= esc(substr((string) $todayRow['jam_masuk'], 11, 5)) ?> (<?= esc(strtoupper((string) $todayRow['status'])) ?>)</span>
                        <form method="post" action="<?= site_url('guru/presensi/clock') ?>" id="formCheckOut">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="checkout">
                            <input type="hidden" name="latitude" class="js-lat">
                            <input type="hidden" name="longitude" class="js-lng">
                            <input type="hidden" name="accuracy" class="js-acc">
                            <input type="hidden" name="is_mock_detected" class="js-mock" value="0">
                            <button type="submit" class="btn btn-success btn-sm js-clock-btn" disabled>Absen Pulang Sekarang</button>
                        </form>
                    <?php else: ?>
                        <span class="badge badge-success">Lengkap Hari Ini: <?= esc(substr((string) $todayRow['jam_masuk'], 11, 5)) ?> &ndash; <?= esc(substr((string) $todayRow['jam_pulang'], 11, 5)) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Ringkasan Kehadiran Bulan <?= (int) $bulan ?>/<?= (int) $tahun ?></h3></div>
        <div class="card-body">
            <div style="display:grid; grid-template-columns: repeat(5, 1fr); gap:8px; text-align:center;">
                <div><strong style="font-size:20px; color:#15803d;"><?= (int) $summary['hadir'] ?></strong><div style="font-size:12px;">Hadir</div></div>
                <div><strong style="font-size:20px; color:#b45309;"><?= (int) $summary['terlambat'] ?></strong><div style="font-size:12px;">Terlambat</div></div>
                <div><strong style="font-size:20px; color:#1d4ed8;"><?= (int) $summary['izin'] ?></strong><div style="font-size:12px;">Izin</div></div>
                <div><strong style="font-size:20px; color:#7c3aed;"><?= (int) $summary['sakit'] ?></strong><div style="font-size:12px;">Sakit</div></div>
                <div><strong style="font-size:20px; color:#0f766e;"><?= (int) $summary['dinas_luar'] ?></strong><div style="font-size:12px;">Dinas Luar</div></div>
            </div>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:20px; align-items:start;">
    <div class="card">
        <div class="card-header"><h3>Ajukan Izin / Sakit / Dinas Luar</h3></div>
        <form method="post" action="<?= site_url('guru/presensi/izin') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-group">
                    <label for="izin_jenis">Jenis Pengajuan</label>
                    <select id="izin_jenis" name="jenis" class="form-control" required>
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                        <option value="dinas_luar">Dinas Luar / Tugas Resmi</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="izin_mulai">Tanggal Mulai</label>
                        <input type="date" id="izin_mulai" name="tanggal_mulai" class="form-control" value="<?= esc($today) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="izin_selesai">Tanggal Selesai</label>
                        <input type="date" id="izin_selesai" name="tanggal_selesai" class="form-control" value="<?= esc($today) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="izin_alasan">Keterangan / Alasan</label>
                    <textarea id="izin_alasan" name="alasan" rows="2" class="form-control" placeholder="Jelaskan keperluan izin / sakit / nomor surat tugas" required minlength="5"></textarea>
                </div>
                <div class="form-group">
                    <label for="izin_lampiran">Lampiran Surat Dokter / Tugas (Opsional, PDF/JPG/PNG maks 2MB)</label>
                    <input type="file" id="izin_lampiran" name="lampiran" accept=".pdf,.jpg,.jpeg,.png" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Kirim Pengajuan</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h3>Riwayat Pengajuan Izin &amp; Kehadiran</h3></div>
        <div class="card-body table-responsive">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Status</th><th>Masuk &ndash; Pulang</th><th>Jarak</th></tr></thead>
                <tbody>
                <?php if (empty($history)): ?>
                    <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">Belum ada catatan presensi bulan ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($history as $row): ?>
                        <tr>
                            <td><?= esc($row['tanggal']) ?></td>
                            <td>
                                <span class="badge badge-info"><?= esc(strtoupper((string) $row['status'])) ?></span>
                                <?php if (! empty($row['is_suspicious_location'])): ?>
                                    <span class="badge badge-danger" title="<?= esc($row['suspicious_reason'] ?? '') ?>">Flag GPS</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= ! empty($row['jam_masuk']) ? esc(substr((string) $row['jam_masuk'], 11, 5)) : '-' ?>
                                &ndash;
                                <?= ! empty($row['jam_pulang']) ? esc(substr((string) $row['jam_pulang'], 11, 5)) : '-' ?>
                            </td>
                            <td><?= $row['jarak_masuk_meter'] !== null ? ((int) $row['jarak_masuk_meter'] . ' m') : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>

            <?php if (! empty($izinList)): ?>
                <hr style="border:none; border-top:1px solid var(--border); margin:16px 0 10px;">
                <strong style="font-size:13px; display:block; margin-bottom:8px;">Status Pengajuan Izin / Dinas Luar</strong>
                <table class="table">
                    <thead><tr><th>Rentang</th><th>Jenis</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($izinList as $iz): ?>
                        <tr>
                            <td><small><?= esc($iz['tanggal_mulai']) ?> s.d. <?= esc($iz['tanggal_selesai']) ?></small></td>
                            <td><?= esc(strtoupper(str_replace('_', ' ', (string) $iz['jenis']))) ?></td>
                            <td><span class="badge <?= $iz['status'] === 'approved' ? 'badge-success' : ($iz['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= esc(strtoupper((string) $iz['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('btnFetchGps');
    var box = document.getElementById('gpsStatusBox');
    if (!btn || !box) return;

    function haversine(lat1, lon1, lat2, lon2) {
        var R = 6371000;
        var dLat = (lat2 - lat1) * Math.PI / 180;
        var dLon = (lon2 - lon1) * Math.PI / 180;
        var a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLon/2) * Math.sin(dLon/2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    }

    var schoolLat = <?= json_encode($school['latitude'] !== null ? (float) $school['latitude'] : null) ?>;
    var schoolLng = <?= json_encode($school['longitude'] !== null ? (float) $school['longitude'] : null) ?>;
    var radius    = <?= (int) ($school['radius_meter'] ?? 150) ?>;

    btn.addEventListener('click', function () {
        if (!navigator.geolocation) {
            box.textContent = 'Browser tidak mendukung GPS/Geolocation.';
            return;
        }
        btn.disabled = true;
        box.textContent = 'Membaca sinyal GPS berakurasi tinggi...';
        navigator.geolocation.getCurrentPosition(function (pos) {
            var lat = pos.coords.latitude;
            var lng = pos.coords.longitude;
            var acc = Math.round(pos.coords.accuracy || 0);
            var dist = (schoolLat !== null && schoolLng !== null) ? Math.round(haversine(schoolLat, schoolLng, lat, lng)) : 0;
            var isSuspicious = (acc === 0 || acc > 1000) ? '1' : '0';

            document.querySelectorAll('.js-lat').forEach(function (el) { el.value = lat.toFixed(7); });
            document.querySelectorAll('.js-lng').forEach(function (el) { el.value = lng.toFixed(7); });
            document.querySelectorAll('.js-acc').forEach(function (el) { el.value = String(acc); });
            document.querySelectorAll('.js-mock').forEach(function (el) { el.value = isSuspicious; });

            if (dist <= radius) {
                box.innerHTML = '<strong style="color:#15803d;">Dalam Radius Sekolah (' + dist + ' m / batas ' + radius + ' m)</strong> &bull; Akurasi: ' + acc + ' m.';
                document.querySelectorAll('.js-clock-btn').forEach(function (b) { b.disabled = false; });
            } else {
                box.innerHTML = '<strong style="color:#dc2626;">Di Luar Radius (' + dist + ' m / batas ' + radius + ' m)</strong> &bull; Gunakan pengajuan Dinas Luar / Izin bila bertugas di luar.';
                document.querySelectorAll('.js-clock-btn').forEach(function (b) { b.disabled = true; });
            }
            btn.disabled = false;
        }, function (err) {
            box.textContent = 'Gagal membaca lokasi GPS: ' + err.message;
            btn.disabled = false;
        }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 });
    });
});
</script>
<?= $this->endSection() ?>
