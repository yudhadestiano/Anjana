<?= $this->extend('layouts/platform') ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:18px;">
    <div style="color:var(--text-muted); font-size:13.5px;">
        Perubahan langsung diterapkan pada homepage publik <code>/</code>.
    </div>
    <a href="<?= site_url('/') ?>" target="_blank" class="btn btn-outline-primary btn-sm">
        Lihat Homepage Anjana &rarr;
    </a>
</div>

<!-- Form Utama Konten Section -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
        <h3>Pengaturan Teks &amp; Gambar &mdash; <?= esc($schema['menu_label']) ?></h3>
        <?php if (! empty($schema['can_hide'])): ?>
            <span class="badge <?= (int) ($sectionData['is_visible'] ?? 1) === 1 ? 'badge-success' : 'badge-muted' ?>">
                <?= (int) ($sectionData['is_visible'] ?? 1) === 1 ? 'Ditampilkan' : 'Disembunyikan' ?>
            </span>
        <?php endif; ?>
    </div>
    <form method="post" action="<?= site_url('platform/cms/' . $sectionKey . '/update') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="card-body">
            <?php if (! empty($schema['can_hide'])): ?>
                <div class="form-group" style="background:var(--surface-subtle); border:1px solid var(--border); padding:10px 14px; border-radius:10px;">
                    <label style="margin:0; cursor:pointer; display:flex; align-items:center; gap:8px;">
                        <input type="checkbox" name="is_visible" value="1" <?= (int) ($sectionData['is_visible'] ?? 1) === 1 ? 'checked' : '' ?>>
                        <strong>Tampilkan section "<?= esc($schema['menu_label']) ?>" di Homepage Anjana</strong>
                    </label>
                </div>
            <?php endif; ?>

            <?php if ($sectionKey === 'topbar'): ?>
                <?php
                $pvBg      = (string) ($sectionData['topbar_bg_color'] ?? '#1c2331');
                $pvCtaBg   = (string) ($sectionData['cta_bg_color'] ?? '#fe551f');
                $pvCtaText = (string) ($sectionData['cta_text_color'] ?? '#ffffff');
                ?>
                <div style="margin-bottom:18px;">
                    <label style="font-size:12px; font-weight:600; color:var(--text-muted); display:block; margin-bottom:6px;">
                        Live Preview Topbar Homepage
                    </label>
                    <div id="topbarPreviewBar" style="background:<?= esc($pvBg) ?>; color:#f8fafc; border-radius:10px; padding:0 18px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; overflow:hidden;">
                        <div style="display:flex; align-items:center; flex-wrap:wrap; gap:18px; padding:10px 0; font-size:13px;">
                            <span>&#128205; <span id="pv_address"><?= esc((string) ($sectionData['address'] ?? 'Jakarta, Indonesia')) ?></span></span>
                            <span>&#9993; <span id="pv_email"><?= esc((string) ($sectionData['email'] ?? 'hello@anjana.sch.id')) ?></span></span>
                            <span>&#128222; <span id="pv_phone"><?= esc((string) ($sectionData['phone'] ?? '+62-21-5099-2026')) ?></span></span>
                        </div>
                        <span id="pv_cta_btn" style="background:<?= esc($pvCtaBg) ?>; color:<?= esc($pvCtaText) ?>; padding:10px 24px; font-weight:700; font-size:13px; display:inline-flex; align-items:center; gap:6px;">
                            &#128640; <span id="pv_cta_text"><?= esc((string) ($sectionData['cta_text'] ?? 'Coba Trial Gratis')) ?></span>
                        </span>
                    </div>
                </div>
            <?php endif; ?>

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:16px;">
                <?php foreach ($schema['fields'] as $fKey => $meta): ?>
                    <?php $val = (string) ($sectionData[$fKey] ?? $meta['default']); ?>
                    <div class="form-group" style="<?= in_array($meta['type'], ['textarea', 'image', 'image_png'], true) ? 'grid-column: 1 / -1;' : '' ?>">
                        <label for="cms_<?= esc($fKey) ?>"><?= esc($meta['label']) ?></label>

                        <?php if ($meta['type'] === 'textarea'): ?>
                            <textarea id="cms_<?= esc($fKey) ?>" name="<?= esc($fKey) ?>" rows="3" class="form-control"><?= esc($val) ?></textarea>

                        <?php elseif ($meta['type'] === 'image' || $meta['type'] === 'image_png'): ?>
                            <?php $isPngOnly = ($meta['type'] === 'image_png'); ?>
                            <div style="display:flex; flex-wrap:wrap; gap:14px; align-items:center; padding:12px; border:1px dashed var(--border); border-radius:10px; background:var(--surface-subtle);">
                                <div style="display:flex; flex-direction:column; gap:6px; align-items:center;">
                                    <img src="<?= esc(\App\Libraries\AnjanaCms::resolveAssetUrl($val, $meta['default'])) ?>"
                                         alt="<?= esc($meta['label']) ?>"
                                         style="width:110px; height:74px; object-fit:contain; background:#fff; border:1px solid var(--border); border-radius:8px; padding:6px;">
                                    <?php if ($isPngOnly): ?>
                                        <div style="width:110px; padding:4px 6px; border-radius:8px; background:#1e293b; text-align:center;">
                                            <img src="<?= esc(\App\Libraries\AnjanaCms::resolveAssetUrl($val, $meta['default'])) ?>"
                                                 alt="Preview Gelap"
                                                 style="height:26px; width:auto; max-width:94px; object-fit:contain;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div style="flex:1; min-width:220px;">
                                    <label style="font-size:12px; color:var(--text-muted); display:block; margin-bottom:4px;">Path Aset / URL <?= $isPngOnly ? 'Logo PNG' : 'Gambar' ?></label>
                                    <input type="text" id="cms_<?= esc($fKey) ?>" name="<?= esc($fKey) ?>" class="form-control" value="<?= esc($val) ?>" style="margin-bottom:8px;">
                                    <label style="font-size:12px; color:var(--text-muted); display:block; margin-bottom:4px;">
                                        <?= $isPngOnly ? 'Upload Logo Baru (Wajib format PNG / .png transparan, maks. 2 MB)' : 'Atau Upload Gambar Baru (JPG/PNG/WEBP maks. 2 MB)' ?>
                                    </label>
                                    <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                                        <input type="file" name="upload_<?= esc($fKey) ?>" accept="<?= $isPngOnly ? '.png,image/png' : '.jpg,.jpeg,.png,.webp' ?>" class="form-control" style="flex:1; min-width:220px;">
                                        <?php if ($val !== $meta['default']): ?>
                                            <button type="submit"
                                                    name="reset_image_field"
                                                    value="<?= esc($fKey) ?>"
                                                    class="btn btn-outline-danger btn-sm"
                                                    onclick="return confirm('Hapus logo kustom dan kembali ke PNG bawaan?')">
                                                Reset ke PNG Bawaan
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                        <?php elseif ($meta['type'] === 'color'): ?>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <input type="color"
                                       id="picker_<?= esc($fKey) ?>"
                                       value="<?= esc($val) ?>"
                                       data-color-target="cms_<?= esc($fKey) ?>"
                                       style="width:48px; height:40px; padding:2px; border:1px solid var(--border); border-radius:8px; background:#fff; cursor:pointer;">
                                <input type="text"
                                       id="cms_<?= esc($fKey) ?>"
                                       name="<?= esc($fKey) ?>"
                                       class="form-control"
                                       value="<?= esc($val) ?>"
                                       pattern="^#[0-9a-fA-F]{6}$"
                                       maxlength="7"
                                       data-color-picker="picker_<?= esc($fKey) ?>"
                                       placeholder="#fe551f">
                            </div>

                        <?php else: ?>
                            <input type="<?= $meta['type'] === 'email' ? 'email' : 'text' ?>" id="cms_<?= esc($fKey) ?>" name="<?= esc($fKey) ?>" class="form-control" value="<?= esc($val) ?>">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top:10px;">
                <button type="submit" class="btn btn-primary">Simpan Perubahan <?= esc($schema['menu_label']) ?></button>
            </div>
        </div>
    </form>
</div>

<!-- Daftar Item Berulang di Section Ini -->
<?php foreach ($itemGroups as $groupKey => $grp): ?>
    <?php
    $gMeta = $grp['meta'];
    $items = $grp['items'];
    ?>
    <div class="card" style="margin-bottom:24px;">
        <div class="card-header">
            <h3><?= esc($gMeta['label']) ?></h3>
        </div>
        <div class="card-body">
            <!-- Tambah Item Baru -->
            <form method="post" action="<?= site_url('platform/cms/' . $sectionKey . '/items/store') ?>" style="background:var(--surface-subtle); border:1px solid var(--border); border-radius:12px; padding:14px; margin-bottom:18px;">
                <?= csrf_field() ?>
                <input type="hidden" name="group_key" value="<?= esc($groupKey) ?>">
                <strong style="display:block; margin-bottom:10px; font-size:13.5px;">+ Tambah Item Baru (<?= esc($gMeta['label']) ?>)</strong>

                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:10px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label><?= esc($gMeta['title_label']) ?> *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <?php if (! empty($gMeta['has_subtitle'])): ?>
                        <div class="form-group" style="margin-bottom:0;">
                            <label><?= esc($gMeta['subtitle_label']) ?></label>
                            <input type="text" name="subtitle" class="form-control">
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($gMeta['has_icon'])): ?>
                        <div class="form-group" style="margin-bottom:0;">
                            <label><?= esc($gMeta['icon_label']) ?></label>
                            <input type="text" name="icon_class" class="form-control" placeholder="flaticon-bullhorn">
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($gMeta['has_link'])): ?>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Teks Link</label>
                            <input type="text" name="link_label" class="form-control" placeholder="Coba Gratis">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>URL Tujuan</label>
                            <input type="text" name="link_url" class="form-control" placeholder="daftar-sekolah?plan=trial">
                        </div>
                    <?php endif; ?>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Urutan</label>
                        <input type="number" name="sort_order" class="form-control" min="0" value="<?= count($items) + 1 ?>">
                    </div>
                </div>
                <?php if (! empty($gMeta['has_desc'])): ?>
                    <div class="form-group" style="margin-top:10px; margin-bottom:10px;">
                        <label><?= esc($gMeta['desc_label']) ?></label>
                        <textarea name="description" rows="2" class="form-control"></textarea>
                    </div>
                <?php endif; ?>
                <div style="margin-top:10px;">
                    <button type="submit" class="btn btn-primary btn-sm">Tambah Item</button>
                </div>
            </form>

            <!-- Tabel Edit Item Eksisting -->
            <div class="table-responsive">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Urut</th>
                        <th><?= esc($gMeta['title_label']) ?></th>
                        <?php if (! empty($gMeta['has_subtitle'])): ?><th><?= esc($gMeta['subtitle_label']) ?></th><?php endif; ?>
                        <?php if (! empty($gMeta['has_desc'])): ?><th><?= esc($gMeta['desc_label']) ?></th><?php endif; ?>
                        <?php if (! empty($gMeta['has_icon'])): ?><th>Ikon</th><?php endif; ?>
                        <?php if (! empty($gMeta['has_link'])): ?><th>Link</th><?php endif; ?>
                        <th>Aktif</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <?php $formId = 'cmsItemForm_' . (int) $it['id']; ?>
                        <tr>
                            <td style="width:70px;">
                                <input form="<?= $formId ?>" type="number" name="sort_order" class="form-control" style="padding:5px 8px;" value="<?= (int) $it['sort_order'] ?>">
                            </td>
                            <td>
                                <input form="<?= $formId ?>" type="text" name="title" class="form-control" style="padding:5px 8px;" value="<?= esc($it['title']) ?>" required>
                            </td>
                            <?php if (! empty($gMeta['has_subtitle'])): ?>
                                <td style="width:110px;">
                                    <input form="<?= $formId ?>" type="text" name="subtitle" class="form-control" style="padding:5px 8px;" value="<?= esc($it['subtitle'] ?? '') ?>">
                                </td>
                            <?php endif; ?>
                            <?php if (! empty($gMeta['has_desc'])): ?>
                                <td>
                                    <textarea form="<?= $formId ?>" name="description" rows="2" class="form-control" style="padding:5px 8px; min-width:200px;"><?= esc($it['description'] ?? '') ?></textarea>
                                </td>
                            <?php endif; ?>
                            <?php if (! empty($gMeta['has_icon'])): ?>
                                <td style="width:140px;">
                                    <input form="<?= $formId ?>" type="text" name="icon_class" class="form-control" style="padding:5px 8px;" value="<?= esc($it['icon_class'] ?? '') ?>">
                                </td>
                            <?php endif; ?>
                            <?php if (! empty($gMeta['has_link'])): ?>
                                <td style="min-width:170px;">
                                    <input form="<?= $formId ?>" type="text" name="link_label" class="form-control" style="padding:5px 8px; margin-bottom:4px;" value="<?= esc($it['link_label'] ?? '') ?>" placeholder="Teks Link">
                                    <input form="<?= $formId ?>" type="text" name="link_url" class="form-control" style="padding:5px 8px;" value="<?= esc($it['link_url'] ?? '') ?>" placeholder="URL">
                                </td>
                            <?php endif; ?>
                            <td style="text-align:center;">
                                <input form="<?= $formId ?>" type="checkbox" name="is_active" value="1" <?= (int) $it['is_active'] === 1 ? 'checked' : '' ?>>
                            </td>
                            <td style="white-space:nowrap;">
                                <form id="<?= $formId ?>" method="post" action="<?= site_url('platform/cms/' . $sectionKey . '/items/update/' . (int) $it['id']) ?>" style="display:inline-block;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                </form>
                                <form method="post" action="<?= site_url('platform/cms/' . $sectionKey . '/items/delete/' . (int) $it['id']) ?>" style="display:inline-block;" onsubmit="return confirm('Hapus item ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script>
(function () {
    document.querySelectorAll('input[type="color"][data-color-target]').forEach(function (picker) {
        var target = document.getElementById(picker.getAttribute('data-color-target'));
        if (!target) return;
        picker.addEventListener('input', function () {
            target.value = picker.value;
            target.dispatchEvent(new Event('input'));
        });
        target.addEventListener('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(target.value.trim())) {
                picker.value = target.value.trim();
            }
        });
    });

    var previewBar = document.getElementById('topbarPreviewBar');
    if (previewBar) {
        var bindText = function (inputId, previewId) {
            var el = document.getElementById(inputId);
            var pv = document.getElementById(previewId);
            if (el && pv) {
                el.addEventListener('input', function () { pv.textContent = el.value; });
            }
        };
        bindText('cms_address', 'pv_address');
        bindText('cms_email', 'pv_email');
        bindText('cms_phone', 'pv_phone');
        bindText('cms_cta_text', 'pv_cta_text');

        var bgIn = document.getElementById('cms_topbar_bg_color');
        var ctaBgIn = document.getElementById('cms_cta_bg_color');
        var ctaTxtIn = document.getElementById('cms_cta_text_color');
        var ctaBtn = document.getElementById('pv_cta_btn');

        if (bgIn) {
            bgIn.addEventListener('input', function () {
                if (/^#[0-9a-fA-F]{6}$/.test(bgIn.value.trim())) previewBar.style.background = bgIn.value.trim();
            });
        }
        if (ctaBgIn && ctaBtn) {
            ctaBgIn.addEventListener('input', function () {
                if (/^#[0-9a-fA-F]{6}$/.test(ctaBgIn.value.trim())) ctaBtn.style.background = ctaBgIn.value.trim();
            });
        }
        if (ctaTxtIn && ctaBtn) {
            ctaTxtIn.addEventListener('input', function () {
                if (/^#[0-9a-fA-F]{6}$/.test(ctaTxtIn.value.trim())) ctaBtn.style.color = ctaTxtIn.value.trim();
            });
        }
    }
})();
</script>
<?= $this->endSection() ?>
