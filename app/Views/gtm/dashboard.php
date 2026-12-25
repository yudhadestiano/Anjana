<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<?php
$geexImg  = base_url('assets/geex/img');
$stages   = \App\Libraries\GtmLeadService::PIPELINE_STAGES;
$personas = \App\Libraries\GtmLeadService::PERSONA_LABELS;
?>

<div class="geex-content__summary">
    <div class="geex-content__summary__count">
        <div class="geex-content__summary__count__single primay-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $counts['total'] ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Total Prospek CRM</p>
                <div style="font-size:11.5px; color:rgba(255,255,255,0.88); margin-top:4px;">
                    Swasta: <strong><?= (int) ($counts['swasta'] ?? 0) ?></strong> &bull;
                    Negeri: <strong><?= (int) ($counts['negeri'] ?? 0) ?></strong>
                </div>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-building" style="color:#AB54DB; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single danger-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $counts['high'] ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Prioritas HIGH (&ge; 70)</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-fire" style="color:#FF5B5B; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single warning-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $counts['demo_trial'] ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Demo &amp; Trial Aktif</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-presentation-play" style="color:#D97706; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single success-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $counts['closed'] ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Pro Closed</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-check-circle" style="color:#00A389; font-size:26px;"></i>
            </div>
        </div>
    </div>

    <div class="geex-content__summary__balance">
        <img src="<?= $geexImg ?>/balance-bg.svg" class="geex-content__summary__balance__img" alt="Database Nasional Anjana">
        <div class="geex-content__summary__balance__content">
            <span class="geex-content__summary__balance__subtitle">Database Sekolah Nasional (Swasta &amp; Negeri)</span>
            <h2 class="geex-content__summary__balance__title"><?= number_format((int) ($dirStats['total'] ?? 0), 0, ',', '.') ?> Sekolah</h2>
            <span class="geex-content__summary__balance__time">
                <strong><?= number_format((int) ($dirStats['swasta'] ?? 0), 0, ',', '.') ?> Swasta</strong> &bull;
                <strong><?= number_format((int) ($dirStats['negeri'] ?? 0), 0, ',', '.') ?> Negeri</strong> &bull;
                WA: <?= number_format((int) ($dirStats['with_wa'] ?? 0), 0, ',', '.') ?> &bull;
                Email: <?= number_format((int) ($dirStats['with_email'] ?? 0), 0, ',', '.') ?>
            </span>
            <div style="display:flex; flex-wrap:wrap; gap:10px;">
                <a href="<?= site_url('gtm/database') ?>" class="geex-content__summary__balance__chip">Database Swasta &amp; Nasional &rarr;</a>
                <?php if (! empty($isLead)): ?>
                    <a href="<?= site_url('gtm/leads/export') ?>" class="geex-content__summary__balance__chip" style="background:rgba(255,255,255,0.14); color:#ffffff !important;">Export CSV CRM</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tambah Prospek Manual & Import CSV -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:18px; margin-bottom:22px;">
    <div class="card">
        <div class="card-header">
            <h3>Tambah Prospek Sekolah Manual</h3>
        </div>
        <div class="card-body">
            <form method="post" action="<?= site_url('gtm/leads/store') ?>">
                <?= csrf_field() ?>
                <div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:10px; margin-bottom:10px;">
                    <div>
                        <label class="form-label">Nama Sekolah <span style="color:#dc2626;">*</span></label>
                        <input type="text" name="nama_sekolah" class="form-control" placeholder="SMA Harapan Bangsa" required>
                    </div>
                    <div>
                        <label class="form-label">Jenjang</label>
                        <select name="jenjang" class="form-control">
                            <?php foreach (['TK', 'SD', 'SMP', 'SMA', 'SMK', 'MA', 'MTS'] as $j): ?>
                                <option value="<?= $j ?>" <?= $j === 'SMA' ? 'selected' : '' ?>><?= $j ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Status Sekolah</label>
                        <select name="status_sekolah" class="form-control">
                            <option value="Swasta" selected>Swasta</option>
                            <option value="Negeri">Negeri</option>
                        </select>
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; margin-bottom:10px;">
                    <div>
                        <label class="form-label">Kota / Kab.</label>
                        <input type="text" name="kota" class="form-control" placeholder="Bekasi">
                    </div>
                    <div>
                        <label class="form-label">Jumlah Siswa</label>
                        <input type="number" name="jumlah_siswa" class="form-control" min="0" placeholder="150-800">
                    </div>
                    <div>
                        <label class="form-label">NPSN (Opsional)</label>
                        <input type="text" name="npsn" class="form-control" placeholder="2023xxxx">
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:10px;">
                    <div>
                        <label class="form-label">Nama Kontak PIC</label>
                        <input type="text" name="nama_kontak" class="form-control" placeholder="Bpk. Budi / Ibu Sari">
                    </div>
                    <div>
                        <label class="form-label">Jabatan</label>
                        <input type="text" name="jabatan" class="form-control" placeholder="Kepala Sekolah / Bendahara / Yayasan">
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:10px;">
                    <div>
                        <label class="form-label">WhatsApp / Telepon</label>
                        <input type="text" name="telepon_wa" class="form-control" placeholder="0812xxxx">
                    </div>
                    <div>
                        <label class="form-label">Email Sekolah / PIC</label>
                        <input type="email" name="email" class="form-control" placeholder="tu@sekolah.sch.id">
                    </div>
                </div>
                <div style="margin-bottom:12px;">
                    <label class="form-label">Catatan Pain Point</label>
                    <input type="text" name="catatan_pain" class="form-control" placeholder="Contoh: rekap SPP & laporan yayasan masih manual Excel">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">+ Simpan &amp; Hitung Skor Otomatis</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Import Excel (.xlsx / .xls) / CSV Prospek ke CRM</h3>
        </div>
        <div class="card-body">
            <p style="font-size:13px; color:var(--text-muted); margin-top:0;">
                Unggah file <strong>Excel (<code>.xlsx</code> / <code>.xls</code>)</strong> atau <strong>CSV (<code>.csv</code>)</strong> seperti <code>leads_sekolah.csv</code> atau hasil skrip <code>process_school_leads.py</code>. Sistem otomatis melakukan deduplikasi berdasarkan NPSN dan menghitung skor prioritas (<code>HIGH</code> / <code>MEDIUM</code> / <code>LOW</code>).
            </p>
            <form method="post" action="<?= site_url('gtm/leads/import') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div style="margin-bottom:12px;">
                    <label class="form-label">Pilih File Excel / CSV (.xlsx / .xls / .csv)</label>
                    <input type="file" name="csv_file" accept=".xlsx,.xls,.csv,.tsv,.txt" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Import File ke Pipeline Sales</button>
            </form>
            <hr style="margin:16px 0; border-color:var(--border-color);">
            <div style="font-size:12.5px; color:var(--text-muted); line-height:1.6;">
                <strong>Aturan Human-in-the-Loop GTM:</strong><br>
                Buka detail setiap prospek untuk menyalin draf pesan WhatsApp/Email sesuai peran (<em>Pengurus Yayasan</em>, <em>Bendahara/TU</em>, atau <em>Kepala Sekolah</em>) dan mencatat log follow-up sebelum mengirim.
            </div>
        </div>
    </div>
</div>

<!-- Filter & Tabel Pipeline Prospek Sales -->
<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <h3>Pipeline Prospek Sekolah (<?= count($leads) ?>)</h3>
            <?php if (! empty($isLead)): ?>
                <form method="post" action="<?= site_url('gtm/leads/recalculate') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-primary btn-sm">Hitung Ulang Skor Semua</button>
                </form>
            <?php endif; ?>
        </div>
        <form method="get" action="<?= site_url('gtm/dashboard') ?>" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control" placeholder="Cari sekolah / kota / NPSN..." style="width:190px;">
            <select name="status_sekolah" class="form-control" style="width:140px;">
                <option value="">Swasta &amp; Negeri</option>
                <option value="Swasta" <?= ($filters['status_sekolah'] ?? '') === 'Swasta' ? 'selected' : '' ?>>Swasta Saja</option>
                <option value="Negeri" <?= ($filters['status_sekolah'] ?? '') === 'Negeri' ? 'selected' : '' ?>>Negeri Saja</option>
            </select>
            <select name="prioritas" class="form-control" style="width:130px;">
                <option value="">Semua Prioritas</option>
                <?php foreach (['HIGH', 'MEDIUM', 'LOW'] as $pr): ?>
                    <option value="<?= $pr ?>" <?= $filters['prioritas'] === $pr ? 'selected' : '' ?>><?= $pr ?></option>
                <?php endforeach; ?>
            </select>
            <select name="persona" class="form-control" style="width:155px;">
                <option value="">Semua Persona</option>
                <?php foreach ($personas as $pk => $pl): ?>
                    <option value="<?= $pk ?>" <?= $filters['persona'] === $pk ? 'selected' : '' ?>><?= esc($pl) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="stage" class="form-control" style="width:170px;">
                <option value="">Semua Tahap Pipeline</option>
                <?php foreach ($stages as $sk => $sl): ?>
                    <option value="<?= $sk ?>" <?= $filters['stage'] === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="<?= site_url('gtm/dashboard') ?>" class="btn btn-secondary btn-sm">Reset</a>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Sekolah &amp; Wilayah</th>
                <th>Kontak &amp; Persona</th>
                <th>Siswa</th>
                <th>Skor &amp; Prioritas</th>
                <th>Stage Pipeline</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($leads === []): ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding:26px; color:var(--text-muted);">
                        Belum ada prospek sesuai filter. Tarik sekolah dari <a href="<?= site_url('gtm/database') ?>">Database 215k Sekolah</a> atau tambah manual di atas.
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($leads as $ld): ?>
                <?php
                $prioBadge = match ($ld['prioritas'] ?? 'LOW') {
                    'HIGH'   => 'badge-danger',
                    'MEDIUM' => 'badge-warning',
                    default  => 'badge-secondary',
                };
                ?>
                <tr>
                    <?php
                    $isNegeri = strcasecmp((string) ($ld['status_sekolah'] ?? 'Swasta'), 'Negeri') === 0;
                    ?>
                    <td>
                        <strong><?= esc($ld['nama_sekolah']) ?></strong>
                        <span class="badge <?= $isNegeri ? 'badge-info' : 'badge-warning' ?>" style="margin-left:5px;">
                            <?= $isNegeri ? 'Negeri' : 'Swasta' ?>
                        </span>
                        <br>
                        <small style="color:var(--text-muted);">
                            <?= esc($ld['jenjang']) ?> &bull; <?= esc($ld['kota'] ?: '-') ?>
                            <?php if (! empty($ld['npsn'])): ?> &bull; NPSN: <code><?= esc($ld['npsn']) ?></code><?php endif; ?>
                        </small>
                    </td>
                    <td style="font-size:12.5px;">
                        <strong><?= esc($ld['nama_kontak'] ?: ($ld['jabatan'] ?: 'Belum terisi')) ?></strong>
                        <span class="badge badge-info" style="margin-left:4px;"><?= esc($ld['persona']) ?></span><br>
                        <small style="color:var(--text-muted);">
                            WA: <?= esc($ld['telepon_wa'] ?: '-') ?> &bull; Email: <?= esc($ld['email'] ?: '-') ?>
                        </small>
                    </td>
                    <td><?= ! empty($ld['jumlah_siswa']) ? number_format((int) $ld['jumlah_siswa'], 0, ',', '.') : '-' ?></td>
                    <td>
                        <strong><?= (int) $ld['skor'] ?></strong>
                        <span class="badge <?= $prioBadge ?>"><?= esc($ld['prioritas']) ?></span>
                    </td>
                    <td>
                        <span class="badge badge-primary"><?= esc($stages[$ld['pipeline_stage']] ?? $ld['pipeline_stage']) ?></span><br>
                        <small style="color:var(--text-muted);">PIC: <?= esc($ld['pic_sales_nama'] ?: '-') ?></small>
                    </td>
                    <td>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <a href="<?= site_url('gtm/leads/' . (int) $ld['id']) ?>" class="btn btn-primary btn-sm">Detail &amp; Draft</a>
                            <a href="<?= site_url('gtm/chat?tab=inbox&lead_id=' . (int) $ld['id']) ?>" class="btn btn-sm" style="background:#059669; color:#fff;">
                                <i class="uil uil-whatsapp"></i> Chat AI
                            </a>
                            <?php if (! empty($isLead)): ?>
                                <form method="post" action="<?= site_url('gtm/leads/delete/' . (int) $ld['id']) ?>" onsubmit="return confirm('Hapus prospek ini dari pipeline CRM?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
