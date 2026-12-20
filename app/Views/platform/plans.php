<?= $this->extend('layouts/platform') ?>

<?= $this->section('content') ?>
<div class="anjana-plans-grid">
    <!-- Form Tambah Paket Baru -->
    <div class="card" style="min-width:0;">
        <div class="card-header"><h3>Tambah Master Paket Baru</h3></div>
        <form method="post" action="<?= site_url('platform/plans/store') ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="np_code">Kode Paket (Unik) *</label>
                        <input type="text" id="np_code" name="code" class="form-control" placeholder="contoh: yayasan" required>
                    </div>
                    <div class="form-group">
                        <label for="np_name">Nama Paket *</label>
                        <input type="text" id="np_name" name="name" class="form-control" placeholder="Yayasan Multi" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="np_tagline">Tagline</label>
                    <input type="text" id="np_tagline" name="tagline" class="form-control" placeholder="Deskripsi singkat untuk kartu harga">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="np_pm">Harga / Bulan (Rp) *</label>
                        <input type="number" id="np_pm" name="price_monthly" class="form-control" min="0" step="1000" value="0" required>
                    </div>
                    <div class="form-group">
                        <label for="np_py">Harga / Tahun (Rp) *</label>
                        <input type="number" id="np_py" name="price_yearly" class="form-control" min="0" step="1000" value="0" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="np_td">Durasi Trial (Hari) *</label>
                        <input type="number" id="np_td" name="trial_days" class="form-control" min="1" value="14" required>
                    </div>
                    <div class="form-group">
                        <label for="np_sort">Urutan Tampil *</label>
                        <input type="number" id="np_sort" name="sort_order" class="form-control" min="0" value="5" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="np_ms">Maks. Siswa (kosong = unlimited)</label>
                        <input type="number" id="np_ms" name="max_students" class="form-control" min="1">
                    </div>
                    <div class="form-group">
                        <label for="np_mt">Maks. Guru (kosong = unlimited)</label>
                        <input type="number" id="np_mt" name="max_teachers" class="form-control" min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label for="np_badge">Label Badge (opsional)</label>
                    <input type="text" id="np_badge" name="badge_label" class="form-control" placeholder="contoh: Hemat 20%">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="np_cta_label">Teks Tombol CTA (opsional)</label>
                        <input type="text" id="np_cta_label" name="cta_label" class="form-control" maxlength="80" placeholder="contoh: Coba Trial 14 Hari (kosong = default Section Harga)">
                    </div>
                    <div class="form-group">
                        <label for="np_cta_url">URL Tombol CTA (opsional)</label>
                        <input type="text" id="np_cta_url" name="cta_url" class="form-control" maxlength="255" placeholder="kosong = otomatis ke Form Onboarding paket ini">
                    </div>
                </div>
                <div class="form-group">
                    <label for="np_feat">Daftar Fitur (1 baris = 1 poin)</label>
                    <textarea id="np_feat" name="features_text" rows="3" class="form-control"></textarea>
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:14px; margin-bottom:14px;">
                    <label><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
                    <label><input type="checkbox" name="is_public" value="1" checked> Tampil di Homepage</label>
                    <label><input type="checkbox" name="show_on_registration" value="1" checked> Tampil di Form Daftar Sekolah</label>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Simpan Master Paket Baru</button>
            </div>
        </form>
    </div>

    <!-- Daftar & Edit Master Paket Eksisting (Adjustable) -->
    <div style="display:flex; flex-direction:column; gap:16px; min-width:0;">
        <?php foreach ($plans as $pl): ?>
            <div class="card">
                <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                    <h3>Paket: <?= esc($pl['name']) ?> (<code><?= esc($pl['code']) ?></code>)</h3>
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        <span class="badge <?= (int) $pl['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $pl['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span>
                        <span class="badge <?= (int) $pl['is_public'] === 1 ? 'badge-info' : 'badge-muted' ?>"><?= (int) $pl['is_public'] === 1 ? 'Homepage' : 'Privat' ?></span>
                        <span class="badge <?= (int) ($pl['show_on_registration'] ?? 1) === 1 ? 'badge-info' : 'badge-muted' ?>"><?= (int) ($pl['show_on_registration'] ?? 1) === 1 ? 'Form Daftar' : 'Non-Form' ?></span>
                    </div>
                </div>
                <form method="post" action="<?= site_url('platform/plans/update/' . (int) $pl['id']) ?>">
                    <?= csrf_field() ?>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Nama Paket *</label>
                                <input type="text" name="name" class="form-control" value="<?= esc($pl['name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Label Badge</label>
                                <input type="text" name="badge_label" class="form-control" value="<?= esc($pl['badge_label'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Tagline</label>
                            <input type="text" name="tagline" class="form-control" value="<?= esc($pl['tagline'] ?? '') ?>">
                        </div>
                        <div class="anjana-form-row-4">
                            <div class="form-group">
                                <label>Harga Bulanan (Rp)</label>
                                <input type="number" name="price_monthly" class="form-control" min="0" step="1000" value="<?= (float) $pl['price_monthly'] ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Harga Tahunan (Rp)</label>
                                <input type="number" name="price_yearly" class="form-control" min="0" step="1000" value="<?= (float) $pl['price_yearly'] ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Trial (Hari)</label>
                                <input type="number" name="trial_days" class="form-control" min="1" value="<?= (int) $pl['trial_days'] ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Urutan</label>
                                <input type="number" name="sort_order" class="form-control" min="0" value="<?= (int) $pl['sort_order'] ?>" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Maks. Siswa (kosong = Unlimited)</label>
                                <input type="number" name="max_students" class="form-control" min="1" value="<?= esc($pl['max_students'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label>Maks. Guru (kosong = Unlimited)</label>
                                <input type="number" name="max_teachers" class="form-control" min="1" value="<?= esc($pl['max_teachers'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Teks Tombol CTA Kartu Harga (opsional)</label>
                                <input type="text" name="cta_label" class="form-control" maxlength="80" value="<?= esc($pl['cta_label'] ?? '') ?>" placeholder="<?= $pl['code'] === 'trial' ? 'Default: Mulai Trial Gratis' : 'Default: Coba Trial ' . esc($pl['name']) . ' / {trial_days} Hari' ?>">
                            </div>
                            <div class="form-group">
                                <label>URL Tujuan Tombol CTA (opsional)</label>
                                <input type="text" name="cta_url" class="form-control" maxlength="255" value="<?= esc($pl['cta_url'] ?? '') ?>" placeholder="Kosong = otomatis /daftar-sekolah?plan=<?= esc($pl['code']) ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Daftar Fitur (1 baris per fitur)</label>
                            <textarea name="features_text" rows="3" class="form-control"><?= esc($pl['features_text'] ?? '') ?></textarea>
                        </div>
                        <?php
                        $flags = json_decode((string) ($pl['feature_flags'] ?? '{}'), true);
                        $flags = is_array($flags) ? $flags : [];
                        $flagLabels = [
                            'ppdb'         => 'PPDB Online',
                            'finance'      => 'Finance & SPP',
                            'presensi_gps' => 'Presensi Guru GPS',
                            'rapor_pdf'    => 'Rapor KKTP A4',
                            'ekspor_penuh' => 'Ekspor Backup Penuh',
                            'portal_wali'  => 'Portal Wali Murid',
                        ];
                        ?>
                        <div class="form-group" style="background:var(--surface-subtle); padding:10px 12px; border-radius:10px; border:1px solid var(--border);">
                            <label style="display:block; margin-bottom:6px; font-size:12.5px;">Pembatasan Modul Paket (Feature Gate)</label>
                            <div style="display:flex; flex-wrap:wrap; gap:10px 16px; font-size:12.5px;">
                                <?php foreach ($flagLabels as $fKey => $fLbl): ?>
                                    <?php $checked = array_key_exists($fKey, $flags) ? ! empty($flags[$fKey]) : true; ?>
                                    <label style="margin:0; font-weight:500;">
                                        <input type="checkbox" name="feature_flags[<?= esc($fKey) ?>]" value="1" <?= $checked ? 'checked' : '' ?>>
                                        <?= esc($fLbl) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div style="display:flex; flex-wrap:wrap; gap:14px;">
                                <label><input type="checkbox" name="is_active" value="1" <?= (int) $pl['is_active'] === 1 ? 'checked' : '' ?>> Aktif</label>
                                <label><input type="checkbox" name="is_public" value="1" <?= (int) $pl['is_public'] === 1 ? 'checked' : '' ?>> Tampil di Homepage Anjana</label>
                                <label><input type="checkbox" name="show_on_registration" value="1" <?= (int) ($pl['show_on_registration'] ?? 1) === 1 ? 'checked' : '' ?>> Tampil di Form Daftar Sekolah</label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan Paket</button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?= $this->endSection() ?>
