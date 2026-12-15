<?php
$idPrefix         = (string) ($idPrefix ?? 'add');
$initMode         = ($initMode ?? 'auto') === 'manual' ? 'manual' : 'auto';
$nipValue         = (string) ($nipValue ?? '');
$kodeSekolahValue = (string) ($kodeSekolahValue ?? ($nipPrefix ?? ''));
$tahunValue       = (int) ($tahunValue ?? ($defaultTahun ?? date('Y')));
$kodeTipeValue    = (string) ($kodeTipeValue ?? '');
$nipPreview       = (string) ($nipPreview ?? '');
$excludeId        = (int) ($excludeId ?? 0);
$teacherTypes     = $teacherTypes ?? [];
?>
<div
    class="nip-mode-card"
    data-nip-widget="1"
    data-preview-url="<?= site_url('admin/guru/preview-nip') ?>"
    data-check-url="<?= site_url('admin/guru/check-nip') ?>"
    data-exclude-id="<?= $excludeId ?>"
    data-default-tahun="<?= (int) date('Y') ?>"
>
    <div class="nip-mode-header">
        <div>
            <label style="margin:0; font-weight:700; font-size:13px; display:block;">NIK / ID Guru (NIP / NUPTK)</label>
            <span style="font-size:11.5px; color:var(--text-muted, #64748b);">Terpisah dari Primary Key internal &bull; Unik per sekolah</span>
        </div>
        <div class="nip-mode-tabs" role="radiogroup" aria-label="Mode Pengisian NIK/ID Guru">
            <label class="nip-mode-tab">
                <input type="radio" name="nip_mode" value="auto" <?= $initMode === 'auto' ? 'checked' : '' ?>>
                <span><i class="uil uil-bolt"></i> Auto-Generate</span>
            </label>
            <label class="nip-mode-tab">
                <input type="radio" name="nip_mode" value="manual" <?= $initMode === 'manual' ? 'checked' : '' ?>>
                <span><i class="uil uil-edit-alt"></i> Input Manual</span>
            </label>
        </div>
    </div>

    <div data-nip-auto-panel style="display:<?= $initMode === 'auto' ? 'block' : 'none' ?>;">
        <div class="nip-auto-grid">
            <div class="form-group" style="margin-bottom:0;">
                <label for="<?= esc($idPrefix) ?>_kode_sekolah">Kode Sekolah</label>
                <input
                    type="text"
                    id="<?= esc($idPrefix) ?>_kode_sekolah"
                    name="kode_sekolah"
                    class="form-control"
                    maxlength="15"
                    value="<?= esc($kodeSekolahValue) ?>"
                    placeholder="Contoh: SMN1"
                    style="text-transform:uppercase;"
                    data-nip-kode-sekolah
                >
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label for="<?= esc($idPrefix) ?>_tahun_masuk">Tahun Masuk</label>
                <input
                    type="number"
                    id="<?= esc($idPrefix) ?>_tahun_masuk"
                    name="tahun_masuk"
                    class="form-control"
                    min="1970"
                    max="2099"
                    value="<?= $tahunValue ?>"
                    data-nip-tahun
                >
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label for="<?= esc($idPrefix) ?>_kode_tipe">Tipe Guru (Opsional)</label>
                <select id="<?= esc($idPrefix) ?>_kode_tipe" name="kode_tipe" class="form-control" data-nip-tipe>
                    <?php foreach ($teacherTypes as $code => $label): ?>
                        <option value="<?= esc($code, 'attr') ?>" <?= $kodeTipeValue === $code ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="nip-preview-pill" style="margin-top:10px;">
            <span data-nip-preview><?= esc($nipPreview) ?></span>
            <span class="badge badge-info" style="font-family:inherit;">Pratinjau Otomatis</span>
        </div>
        <small class="form-hint" style="display:block; margin-top:6px;">
            Format <code>[KODE_SEKOLAH]-[TAHUN]-[TIPE]-[URUT]</code> atau <code>[KODE_SEKOLAH]-[TAHUN]-[URUT]</code> jika tipe tidak dipilih.
        </small>
    </div>

    <div data-nip-manual-panel style="display:<?= $initMode === 'manual' ? 'block' : 'none' ?>;">
        <div class="form-group" style="margin-bottom:0;">
            <label for="<?= esc($idPrefix) ?>_nip">Ketik NIK / NIP / NUPTK Manual</label>
            <input
                type="text"
                id="<?= esc($idPrefix) ?>_nip"
                name="nip"
                class="form-control"
                maxlength="50"
                value="<?= esc($nipValue) ?>"
                placeholder="Contoh: 198501012010011001 atau NUPTK"
                data-nip-manual-input
                <?= $initMode === 'auto' ? 'disabled' : 'required' ?>
            >
            <span class="nip-feedback" data-nip-feedback></span>
        </div>
    </div>
</div>
