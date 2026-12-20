<?php if (! empty($pengumuman)): ?>
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <div>
            <h3 style="margin:0;">Pengumuman Resmi Sekolah</h3>
            <small style="color:var(--text-muted);">Informasi terbaru dari Kepala Sekolah / Tata Usaha.</small>
        </div>
        <span class="badge badge-info"><?= count($pengumuman) ?> Info</span>
    </div>
    <div class="card-body" style="display:flex; flex-direction:column; gap:10px;">
        <?php foreach ($pengumuman as $pg): ?>
            <div style="border:1px solid <?= ! empty($pg['is_pinned']) ? '#FDE68A' : 'var(--border)' ?>; background:<?= ! empty($pg['is_pinned']) ? '#FFFBEB' : 'var(--surface-subtle)' ?>; border-radius:12px; padding:12px 14px;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                    <strong style="font-size:14px;">
                        <?php if (! empty($pg['is_pinned'])): ?>
                            <span class="badge badge-warning" style="margin-right:4px;">PENTING</span>
                        <?php endif; ?>
                        <?= esc($pg['judul']) ?>
                    </strong>
                    <small style="color:var(--text-muted);"><?= esc(substr((string) ($pg['created_at'] ?? ''), 0, 10)) ?></small>
                </div>
                <div style="font-size:13px; color:var(--text); line-height:1.55; white-space:pre-line;"><?= esc($pg['isi']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
