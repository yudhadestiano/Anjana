<?php
/**
 * Shared editor table untuk Kehadiran, Sikap Spiritual/Sosial, Ekstrakurikuler & Catatan Wali Kelas.
 * Digunakan bersama oleh Admin (`/admin/nilai/sikap-absensi`) dan Wali Kelas (`/guru/nilai/wali-kelas`).
 */
$sikapOptions = ['Sangat Baik', 'Baik', 'Cukup', 'Perlu Bimbingan'];
$ekskulPredOptions = ['Sangat Baik', 'Baik', 'Cukup', 'Kurang'];
?>
<div class="card">
    <div class="card-header" style="gap:12px; flex-wrap:wrap;">
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <a href="<?= esc($backUrl) ?>" class="btn btn-secondary">&larr; Kembali</a>
            <form method="get" action="<?= esc($filterActionUrl) ?>" class="filter-form">
                <select name="tahun_ajaran_id" class="form-control form-control-inline">
                    <?php foreach ($tahunAjaranList as $ta): ?>
                        <option value="<?= (int) $ta['id'] ?>" <?= (int) $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                            <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                            <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : ' - Arsip' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($kelasList !== []): ?>
                    <select name="kelas_id" class="form-control form-control-inline">
                        <?php foreach ($kelasList as $k): ?>
                            <option value="<?= (int) $k['id'] ?>" <?= (int) $selectedKelasId === (int) $k['id'] ? 'selected' : '' ?>>
                                Kelas <?= esc($k['nama_kelas']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </form>
        </div>

        <span class="badge <?= $isReadOnly ? 'badge-warning' : 'badge-success' ?>">
            <?php if (! empty($periodStatus['is_locked'])): ?>
                Periode Final (Terkunci)
            <?php elseif ($isReadOnly): ?>
                Mode Arsip (Read-Only)
            <?php else: ?>
                Draft Periode (Dapat Diedit)
            <?php endif; ?>
        </span>
    </div>

    <?php if ($kelasList === []): ?>
        <div class="card-body">
            <p class="empty-state"><?= esc($emptyKelasMessage ?? 'Belum ada kelas pada tahun ajaran ini.') ?></p>
        </div>
    <?php elseif ($siswaList === []): ?>
        <div class="card-body">
            <p class="empty-state">Belum ada siswa aktif yang ditempatkan di kelas ini pada tahun ajaran terpilih.</p>
        </div>
    <?php else: ?>
        <form method="post" action="<?= esc($saveActionUrl) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="tahun_ajaran_id" value="<?= (int) $selectedTa ?>">
            <input type="hidden" name="kelas_id" value="<?= (int) $selectedKelasId ?>">

            <div class="card-body" style="padding-bottom:8px;">
                <small style="color:var(--text-muted);">
                    Rekap ini akan tampil otomatis pada halaman <strong>Rapor PDF A4</strong> dan portal siswa untuk periode terpilih.
                </small>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="min-width:175px;">Siswa</th>
                            <th style="min-width:86px;">Sakit</th>
                            <th style="min-width:86px;">Izin</th>
                            <th style="min-width:86px;">Alpa</th>
                            <th style="min-width:140px;">Sikap Spiritual</th>
                            <th style="min-width:140px;">Sikap Sosial</th>
                            <th style="min-width:255px;">Ekstrakurikuler &amp; Keterangan (1 &amp; 2)</th>
                            <th style="min-width:220px;">Kokurikuler (P5)</th>
                            <th style="min-width:220px;">Catatan Wali Kelas &amp; Keputusan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siswaList as $row): ?>
                            <?php
                            $sid   = (int) $row['siswa_id'];
                            $rec   = $recapMap[$sid] ?? [];
                            $ek    = $rec['ekstrakurikuler'] ?? [];
                            $ek0   = $ek[0] ?? ['nama_ekskul' => '', 'predikat' => 'Baik', 'keterangan' => ''];
                            $ek1   = $ek[1] ?? ['nama_ekskul' => '', 'predikat' => 'Baik', 'keterangan' => ''];
                            ?>
                            <tr>
                                <td>
                                    <strong><?= esc($row['nama_siswa']) ?></strong><br>
                                    <small style="color:var(--text-muted);">NIS: <?= esc($row['nis']) ?></small>
                                </td>
                                <td>
                                    <input type="number" name="recap[<?= $sid ?>][sakit]" class="form-control" min="0" value="<?= (int) ($rec['sakit'] ?? 0) ?>" <?= $isReadOnly ? 'disabled' : '' ?>>
                                </td>
                                <td>
                                    <input type="number" name="recap[<?= $sid ?>][izin]" class="form-control" min="0" value="<?= (int) ($rec['izin'] ?? 0) ?>" <?= $isReadOnly ? 'disabled' : '' ?>>
                                </td>
                                <td>
                                    <input type="number" name="recap[<?= $sid ?>][tanpa_keterangan]" class="form-control" min="0" value="<?= (int) ($rec['tanpa_keterangan'] ?? 0) ?>" <?= $isReadOnly ? 'disabled' : '' ?>>
                                </td>
                                <td>
                                    <select name="recap[<?= $sid ?>][sikap_spiritual]" class="form-control" <?= $isReadOnly ? 'disabled' : '' ?>>
                                        <?php foreach ($sikapOptions as $opt): ?>
                                            <option value="<?= esc($opt) ?>" <?= ($rec['sikap_spiritual'] ?? 'Baik') === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="recap[<?= $sid ?>][sikap_sosial]" class="form-control" <?= $isReadOnly ? 'disabled' : '' ?>>
                                        <?php foreach ($sikapOptions as $opt): ?>
                                            <option value="<?= esc($opt) ?>" <?= ($rec['sikap_sosial'] ?? 'Baik') === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <div style="display:flex; gap:6px; margin-bottom:4px;">
                                        <input type="text" name="recap[<?= $sid ?>][ekstrakurikuler][0][nama_ekskul]" class="form-control" placeholder="Ekskul 1 (cth: Pramuka)" value="<?= esc((string) ($ek0['nama_ekskul'] ?? '')) ?>" <?= $isReadOnly ? 'disabled' : '' ?>>
                                        <select name="recap[<?= $sid ?>][ekstrakurikuler][0][predikat]" class="form-control" style="max-width:115px;" <?= $isReadOnly ? 'disabled' : '' ?>>
                                            <?php foreach ($ekskulPredOptions as $po): ?>
                                                <option value="<?= esc($po) ?>" <?= ($ek0['predikat'] ?? 'Baik') === $po ? 'selected' : '' ?>><?= esc($po) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <input type="text" name="recap[<?= $sid ?>][ekstrakurikuler][0][keterangan]" class="form-control" style="margin-bottom:8px; font-size:12px;" placeholder="Keterangan capaian Ekskul 1..." value="<?= esc((string) ($ek0['keterangan'] ?? '')) ?>" <?= $isReadOnly ? 'disabled' : '' ?>>
                                    <div style="display:flex; gap:6px; margin-bottom:4px;">
                                        <input type="text" name="recap[<?= $sid ?>][ekstrakurikuler][1][nama_ekskul]" class="form-control" placeholder="Ekskul 2 (opsional)" value="<?= esc((string) ($ek1['nama_ekskul'] ?? '')) ?>" <?= $isReadOnly ? 'disabled' : '' ?>>
                                        <select name="recap[<?= $sid ?>][ekstrakurikuler][1][predikat]" class="form-control" style="max-width:115px;" <?= $isReadOnly ? 'disabled' : '' ?>>
                                            <?php foreach ($ekskulPredOptions as $po): ?>
                                                <option value="<?= esc($po) ?>" <?= ($ek1['predikat'] ?? 'Baik') === $po ? 'selected' : '' ?>><?= esc($po) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <input type="text" name="recap[<?= $sid ?>][ekstrakurikuler][1][keterangan]" class="form-control" style="font-size:12px;" placeholder="Keterangan capaian Ekskul 2..." value="<?= esc((string) ($ek1['keterangan'] ?? '')) ?>" <?= $isReadOnly ? 'disabled' : '' ?>>
                                </td>
                                <td>
                                    <textarea name="recap[<?= $sid ?>][kokurikuler]" class="form-control" rows="3" placeholder="Capaian penguatan profil lulusan / P5 semester ini..." <?= $isReadOnly ? 'disabled' : '' ?>><?= esc((string) ($rec['kokurikuler'] ?? '')) ?></textarea>
                                </td>
                                <td>
                                    <textarea name="recap[<?= $sid ?>][catatan_wali_kelas]" class="form-control" rows="2" placeholder="Catatan pembinaan wali kelas..." <?= $isReadOnly ? 'disabled' : '' ?>><?= esc((string) ($rec['catatan_wali_kelas'] ?? '')) ?></textarea>
                                    <input type="text" name="recap[<?= $sid ?>][keputusan_periode]" class="form-control" style="margin-top:6px;" placeholder="Keputusan (cth: Naik Kelas / Lanjut)" value="<?= esc((string) ($rec['keputusan_periode'] ?? '')) ?>" <?= $isReadOnly ? 'disabled' : '' ?>>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (! $isReadOnly): ?>
                <div class="modal-footer" style="justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary">Simpan Rekap Kelas</button>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>
