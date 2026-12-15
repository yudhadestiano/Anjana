<?php
/** @var string $type ('bank'|'education') */
if (($type ?? '') === 'bank'):
    $selected = (string) ($selected ?? '');
    $allKnown = [];
    foreach (($bankGroups ?? []) as $groupBanks) {
        foreach ($groupBanks as $b) {
            $allKnown[] = $b;
        }
    }
    ?>
    <option value="">-- Cari &amp; Pilih Nama Bank --</option>
    <?php if ($selected !== '' && ! in_array($selected, $allKnown, true)): ?>
        <option value="<?= esc($selected, 'attr') ?>" selected><?= esc($selected) ?> (data lama)</option>
    <?php endif; ?>
    <?php foreach (($bankGroups ?? []) as $groupLabel => $groupBanks): ?>
        <optgroup label="<?= esc($groupLabel, 'attr') ?>">
            <?php foreach ($groupBanks as $bankName): ?>
                <option value="<?= esc($bankName, 'attr') ?>" <?= $selected === $bankName ? 'selected' : '' ?>>
                    <?= esc($bankName) ?>
                </option>
            <?php endforeach; ?>
        </optgroup>
    <?php endforeach; ?>
<?php elseif (($type ?? '') === 'education'):
    $selected = (string) ($selected ?? '');
    $eduList  = $educations ?? [];
    ?>
    <option value="">-- Pilih Pendidikan Terakhir --</option>
    <?php if ($selected !== '' && ! in_array($selected, $eduList, true)): ?>
        <option value="<?= esc($selected, 'attr') ?>" selected><?= esc($selected) ?> (data lama)</option>
    <?php endif; ?>
    <?php foreach ($eduList as $edu): ?>
        <option value="<?= esc($edu, 'attr') ?>" <?= $selected === $edu ? 'selected' : '' ?>>
            <?= esc($edu) ?>
        </option>
    <?php endforeach; ?>
<?php endif; ?>
