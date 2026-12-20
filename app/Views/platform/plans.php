<?= $this->extend('layouts/platform') ?>

<?= $this->section('content') ?>
<?php
$flagLabels = [
    'ppdb'         => 'PPDB Online',
    'finance'      => 'Finance & SPP',
    'presensi_gps' => 'Presensi Guru GPS',
    'rapor_pdf'    => 'Rapor KKTP A4',
    'ekspor_penuh' => 'Ekspor Backup Penuh',
    'portal_wali'  => 'Portal Wali Murid',
];
?>
<div class="anjana-plans-grid">
    <!-- Form Tambah Paket Baru -->
    <div class="card" style="min-width:0;">
        <div class="card-header"><h3>Tambah Master Paket Baru</h3></div>
        <form method="post" action="<?= site_url('platform/plans/store') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="feature_flags[_submitted]" value="1">
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="np_code">Kode Paket (Unik) *</label>
                        <input type="text" id="np_code" name="code" class="form-control" value="<?= esc(old('code') ?? '') ?>" placeholder="contoh: yayasan" required>
                    </div>
                    <div class="form-group">
                        <label for="np_name">Nama Paket *</label>
                        <input type="text" id="np_name" name="name" class="form-control" value="<?= esc(old('name') ?? '') ?>" placeholder="Yayasan Multi" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="np_tagline">Tagline</label>
                    <input type="text" id="np_tagline" name="tagline" class="form-control" value="<?= esc(old('tagline') ?? '') ?>" placeholder="Deskripsi singkat untuk kartu harga">
                </div>
                <div class="form-group">
                    <label for="np_desc">Deskripsi Lengkap Paket</label>
                    <textarea id="np_desc" name="description" rows="2" class="form-control" placeholder="Penjelasan nilai paket bagi sekolah/yayasan"><?= esc(old('description') ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="np_pm">Harga / Bulan (Rp) *</label>
                        <input type="number" id="np_pm" name="price_monthly" class="form-control" min="0" step="1" value="<?= esc(old('price_monthly') ?? '0') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="np_py">Harga / Tahun (Rp) *</label>
                        <input type="number" id="np_py" name="price_yearly" class="form-control" min="0" step="1" value="<?= esc(old('price_yearly') ?? '0') ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="np_td">Durasi Trial (Hari) *</label>
                        <input type="number" id="np_td" name="trial_days" class="form-control" min="0" value="<?= esc(old('trial_days') ?? '14') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="np_sort">Urutan Tampil *</label>
                        <input type="number" id="np_sort" name="sort_order" class="form-control" min="0" value="<?= esc(old('sort_order') ?? '5') ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="np_ms">Maks. Siswa (kosong = unlimited)</label>
                        <input type="number" id="np_ms" name="max_students" class="form-control" min="1" value="<?= esc(old('max_students') ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="np_mt">Maks. Guru (kosong = unlimited)</label>
                        <input type="number" id="np_mt" name="max_teachers" class="form-control" min="1" value="<?= esc(old('max_teachers') ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="np_badge">Label Badge (opsional)</label>
                    <input type="text" id="np_badge" name="badge_label" class="form-control" value="<?= esc(old('badge_label') ?? '') ?>" placeholder="contoh: Hemat 20%">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="np_cta_label">Teks Tombol CTA (opsional)</label>
                        <input type="text" id="np_cta_label" name="cta_label" class="form-control" maxlength="80" value="<?= esc(old('cta_label') ?? '') ?>" placeholder="contoh: Coba Trial 14 Hari">
                    </div>
                    <div class="form-group">
                        <label for="np_cta_url">URL Tombol CTA (opsional)</label>
                        <input type="text" id="np_cta_url" name="cta_url" class="form-control" maxlength="255" value="<?= esc(old('cta_url') ?? '') ?>" placeholder="kosong = otomatis ke Form Onboarding paket ini">
                    </div>
                </div>
                <div class="form-group">
                    <label for="np_feat">Daftar Fitur (1 baris = 1 poin, maks. 2000 karakter)</label>
                    <textarea id="np_feat" name="features_text" rows="3" maxlength="2000" class="form-control"><?= esc(old('features_text') ?? '') ?></textarea>
                </div>
                <div class="form-group" style="background:var(--surface-subtle); padding:10px 12px; border-radius:10px; border:1px solid var(--border);">
                    <label style="display:block; margin-bottom:6px; font-size:12.5px;">Pembatasan Modul Paket (Feature Gate)</label>
                    <div style="display:flex; flex-wrap:wrap; gap:10px 16px; font-size:12.5px;">
                        <?php $oldFlags = old('feature_flags'); ?>
                        <?php foreach ($flagLabels as $fKey => $fLbl): ?>
                            <?php $checked = is_array($oldFlags) ? ! empty($oldFlags[$fKey]) : true; ?>
                            <label style="margin:0; font-weight:500;">
                                <input type="checkbox" name="feature_flags[<?= esc($fKey) ?>]" value="1" <?= $checked ? 'checked' : '' ?>>
                                <?= esc($fLbl) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:14px; margin-bottom:14px;">
                    <label><input type="checkbox" name="is_active" value="1" <?= old('is_active') === null || old('is_active') === '1' ? 'checked' : '' ?>> Aktif</label>
                    <label><input type="checkbox" name="is_public" value="1" <?= old('is_public') === null || old('is_public') === '1' ? 'checked' : '' ?>> Tampil di Homepage</label>
                    <label><input type="checkbox" name="show_on_registration" value="1" <?= old('show_on_registration') === null || old('show_on_registration') === '1' ? 'checked' : '' ?>> Tampil di Form Daftar Sekolah</label>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Simpan Master Paket Baru</button>
            </div>
        </form>
    </div>

    <!-- Daftar & Edit Master Paket Eksisting (Adjustable) -->
    <div style="display:flex; flex-direction:column; gap:16px; min-width:0;">
        <?php foreach ($plans as $pl): ?>
            <?php $isArchived = (int) ($pl['is_archived'] ?? 0) === 1; ?>
            <div class="card" style="<?= $isArchived ? 'opacity:0.72;' : '' ?>">
                <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                    <h3>Paket: <?= esc($pl['name']) ?> (<code><?= esc($pl['code']) ?></code>)</h3>
                    <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                        <?php if ($isArchived): ?>
                            <span class="badge badge-danger">DIARSIPKAN</span>
                        <?php endif; ?>
                        <span class="badge <?= (int) $pl['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $pl['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span>
                        <span class="badge <?= (int) $pl['is_public'] === 1 ? 'badge-info' : 'badge-muted' ?>"><?= (int) $pl['is_public'] === 1 ? 'Homepage' : 'Privat' ?></span>
                        <span class="badge <?= (int) ($pl['show_on_registration'] ?? 1) === 1 ? 'badge-info' : 'badge-muted' ?>"><?= (int) ($pl['show_on_registration'] ?? 1) === 1 ? 'Form Daftar' : 'Non-Form' ?></span>
                        <?php if (strtolower((string) $pl['code']) !== 'trial'): ?>
                            <form method="post" action="<?= site_url('platform/plans/archive/' . (int) $pl['id']) ?>" style="display:inline-block;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm <?= $isArchived ? 'btn-primary' : 'btn-outline-danger' ?>" style="padding:3px 9px; font-size:11.5px;">
                                    <?= $isArchived ? 'Pulihkan' : 'Arsipkan' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <form method="post" action="<?= site_url('platform/plans/update/' . (int) $pl['id']) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="feature_flags[_submitted]" value="1">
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
                        <div class="form-group">
                            <label>Deskripsi Lengkap Paket</label>
                            <textarea name="description" rows="2" class="form-control"><?= esc($pl['description'] ?? '') ?></textarea>
                        </div>
                        <div class="anjana-form-row-4">
                            <div class="form-group">
                                <label>Harga Bulanan (Rp)</label>
                                <input type="number" name="price_monthly" class="form-control" min="0" step="1" value="<?= (float) $pl['price_monthly'] ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Harga Tahunan (Rp)</label>
                                <input type="number" name="price_yearly" class="form-control" min="0" step="1" value="<?= (float) $pl['price_yearly'] ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Trial (Hari)</label>
                                <input type="number" name="trial_days" class="form-control" min="0" value="<?= (int) $pl['trial_days'] ?>" required>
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
                            <textarea name="features_text" rows="3" maxlength="2000" class="form-control"><?= esc($pl['features_text'] ?? '') ?></textarea>
                        </div>
                        <?php
                        $flags = json_decode((string) ($pl['feature_flags'] ?? '{}'), true);
                        $flags = is_array($flags) ? $flags : [];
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
