<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<?php
$baseRoute     = $baseRoute ?? 'gtm/database';
$lockedJenjang = $lockedJenjang ?? '';
$existingMap   = $existingMap ?? [];
?>

<div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px;">
    <a href="<?= site_url('gtm/database/sd') ?>" class="btn <?= $lockedJenjang === 'SD' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Database SD</a>
    <a href="<?= site_url('gtm/database/smp') ?>" class="btn <?= $lockedJenjang === 'SMP' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Database SMP</a>
    <a href="<?= site_url('gtm/database/sma') ?>" class="btn <?= $lockedJenjang === 'SMA' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Database SMA</a>
    <a href="<?= site_url('gtm/database/smk') ?>" class="btn <?= $lockedJenjang === 'SMK' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Database SMK</a>
    <a href="<?= site_url('gtm/database') ?>" class="btn <?= $lockedJenjang === '' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Semua Jenjang</a>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:16px; margin-bottom:20px;">
    <div class="geex-content__summary__count__single primay-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= number_format((int) ($stats['total'] ?? 0), 0, ',', '.') ?></h4>
            <p class="geex-content__summary__count__single__subtitle" style="font-weight:600;">
                Jumlah Sekolah <?= $lockedJenjang !== '' ? '(' . esc($lockedJenjang) . ')' : 'Indonesia' ?>
            </p>
            <div style="font-size:11.5px; color:rgba(255,255,255,0.85); margin-top:4px;">
                Swasta: <strong><?= number_format((int) ($stats['swasta'] ?? 0), 0, ',', '.') ?></strong> &bull;
                Negeri: <strong><?= number_format((int) ($stats['negeri'] ?? 0), 0, ',', '.') ?></strong>
            </div>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-building" style="color:#AB54DB; font-size:26px;"></i>
        </div>
    </div>

    <div class="geex-content__summary__count__single success-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= number_format((int) ($stats['with_wa'] ?? 0), 0, ',', '.') ?></h4>
            <p class="geex-content__summary__count__single__subtitle" style="font-weight:600;">Sekolah Ada WhatsApp / Telp</p>
            <div style="font-size:11.5px; color:rgba(255,255,255,0.88); margin-top:4px;">
                Swasta ber-WA/Telp: <strong><?= number_format((int) ($stats['swasta_with_wa'] ?? 0), 0, ',', '.') ?></strong>
            </div>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-whatsapp" style="color:#00A389; font-size:26px;"></i>
        </div>
    </div>

    <div class="geex-content__summary__count__single" style="background:linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%) !important;">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= number_format((int) ($stats['with_email'] ?? 0), 0, ',', '.') ?></h4>
            <p class="geex-content__summary__count__single__subtitle" style="font-weight:600;">Sekolah Ada Email</p>
            <div style="font-size:11.5px; color:rgba(255,255,255,0.88); margin-top:4px;">
                Swasta ber-Email: <strong><?= number_format((int) ($stats['swasta_with_email'] ?? 0), 0, ',', '.') ?></strong>
            </div>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-envelope-alt" style="color:#2563EB; font-size:26px;"></i>
        </div>
    </div>

    <div class="geex-content__summary__count__single warning-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= number_format((int) ($stats['with_students'] ?? 0), 0, ',', '.') ?></h4>
            <p class="geex-content__summary__count__single__subtitle" style="font-weight:600;">Terisi Jumlah Siswa</p>
            <div style="font-size:11.5px; color:rgba(255,255,255,0.92); margin-top:4px;">
                Punya WA/Email: <strong><?= number_format((int) ($stats['with_any_contact'] ?? 0), 0, ',', '.') ?></strong> sekolah
            </div>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-users-alt" style="color:#D97706; font-size:26px;"></i>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom:18px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3><?= esc($title ?? 'Direktori Sekolah Seluruh Indonesia') ?></h3>
            <small style="color:var(--text-muted);">
                Total <?= $lockedJenjang !== '' ? esc($lockedJenjang) . ' ' : '' ?>Terindeks:
                <strong><?= number_format((int) ($stats['total'] ?? 0), 0, ',', '.') ?></strong> sekolah
                (Swasta: <strong><?= number_format((int) ($stats['swasta'] ?? 0), 0, ',', '.') ?></strong> &bull;
                Negeri: <strong><?= number_format((int) ($stats['negeri'] ?? 0), 0, ',', '.') ?></strong>)
                &bull; Sumber:
                <span class="badge badge-secondary" style="font-size:10.5px;">Scraper Python: <?= number_format((int) ($stats['from_python'] ?? 0), 0, ',', '.') ?></span>
                <span class="badge badge-success" style="font-size:10.5px;">Google Maps: <?= number_format((int) ($stats['from_maps'] ?? 0), 0, ',', '.') ?></span>
                <?php if ((int) ($stats['from_python_maps'] ?? 0) > 0): ?>
                    <span class="badge badge-primary" style="font-size:10.5px;">Python + Maps: <?= number_format((int) ($stats['from_python_maps'] ?? 0), 0, ',', '.') ?></span>
                <?php endif; ?>
            </small>
        </div>
        <a href="<?= site_url('gtm/dashboard') ?>" class="btn btn-secondary btn-sm">&larr; Pipeline CRM</a>
    </div>
    <div class="card-body">
        <?php if (! $available): ?>
            <div class="anjana-alert anjana-alert-error">
                <?= esc($dirError !== '' ? $dirError : 'Database SQLite nasional tidak tersedia.') ?>
            </div>
        <?php else: ?>
            <div style="padding:10px 14px; border-radius:10px; background:#F8FAFC; border:1px solid #E2E8F0; font-size:12.5px; color:#334155; margin-bottom:14px;">
                <strong>Info Data Kontak:</strong> Basis data Kemendikbud/NPSN hanya memuat nama, alamat, dan status sekolah. Gunakan tombol <strong>Isi Email / WA</strong> (atau <em>Cari Google</em> / <em>Sekolah Kita</em>), atau unggah file CSV rekap massal di bawah untuk mengisi <strong>Jumlah Siswa, Email &amp; WhatsApp</strong> ribuan sekolah sekaligus.
            </div>

            <details style="margin-bottom:16px; border:1px solid #E2E8F0; border-radius:12px; padding:10px 14px; background:#FFFFFF;">
                <summary style="cursor:pointer; font-weight:600; font-size:13.5px; color:#1E3A8A;">
                    Import Update Massal Excel (.xlsx / .xls) / CSV (Jumlah Siswa, Email, No. WhatsApp, PIC) &darr;
                </summary>
                <div style="margin-top:10px; font-size:12.5px; color:#475569;">
                    Mendukung langsung file <strong>Excel (<code>.xlsx</code> &amp; <code>.xls</code>)</strong> maupun <strong>CSV (<code>.csv</code> koma/titik koma)</strong> atau <strong>TSV</strong> dari <code>data.kemendikdasmen.go.id</code> / Excel lama / Google Sheets.<br>
                    Kolom pencocokan: <code>npsn</code> (atau <code>nama_sekolah</code> + <code>kota</code>). Kolom update opsional: <code>jumlah_siswa</code> / <code>peserta_didik</code> / <code>jml_pd</code>, <code>telepon_wa</code> / <code>wa</code>, <code>email</code>, <code>nama_kontak</code>, <code>jabatan</code>.
                </div>
                <form method="post" action="<?= site_url('gtm/database/import-enrich') ?>" enctype="multipart/form-data" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:10px;">
                    <?= csrf_field() ?>
                    <input type="file" name="csv_file" accept=".xlsx,.xls,.csv,.tsv,.txt" class="form-control" style="max-width:340px;" required>
                    <button type="submit" class="btn btn-primary btn-sm">Upload &amp; Update Database Sekolah</button>
                </form>
            </details>

            <form method="get" action="<?= site_url($baseRoute) ?>" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; margin-bottom:16px;">
                <select name="provinsi" class="form-control">
                    <option value="">Semua Provinsi</option>
                    <?php foreach ($provinces as $pr): ?>
                        <option value="<?= esc($pr) ?>" <?= $filters['provinsi'] === $pr ? 'selected' : '' ?>><?= esc($pr) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="kota" value="<?= esc($filters['kota']) ?>" class="form-control" placeholder="Kota / Kab. (misal: Bekasi)">
                <?php if ($lockedJenjang === ''): ?>
                    <select name="jenjang" class="form-control">
                        <?php foreach (['ALL' => 'Semua Jenjang', 'SD' => 'SD', 'SMP' => 'SMP', 'SMA' => 'SMA', 'SMK' => 'SMK', 'SLB' => 'SLB'] as $jk => $jl): ?>
                            <option value="<?= $jk ?>" <?= $filters['jenjang'] === $jk ? 'selected' : '' ?>><?= esc($jl) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <select name="status" class="form-control">
                    <option value="S" <?= $filters['status'] === 'S' ? 'selected' : '' ?>>Swasta Saja (Beachhead)</option>
                    <option value="N" <?= $filters['status'] === 'N' ? 'selected' : '' ?>>Negeri</option>
                    <option value="ALL" <?= $filters['status'] === 'ALL' ? 'selected' : '' ?>>Semua Status</option>
                </select>
                <select name="has_contact" class="form-control">
                    <option value="">Semua Status Kontak</option>
                    <option value="1" <?= ($filters['has_contact'] ?? '') === '1' ? 'selected' : '' ?>>Sudah Ada Email / WA</option>
                </select>
                <select name="data_source" class="form-control">
                    <option value="">Semua Sumber Data</option>
                    <option value="python_scraper" <?= ($filters['data_source'] ?? '') === 'python_scraper' ? 'selected' : '' ?>>Scraper Python (Kemendikbud)</option>
                    <option value="google_maps" <?= ($filters['data_source'] ?? '') === 'google_maps' ? 'selected' : '' ?>>Google Maps (Baru)</option>
                    <option value="python_maps" <?= ($filters['data_source'] ?? '') === 'python_maps' ? 'selected' : '' ?>>Scraper Python + Maps</option>
                    <option value="maps_any" <?= ($filters['data_source'] ?? '') === 'maps_any' ? 'selected' : '' ?>>Semua dari Google Maps</option>
                </select>
                <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control" placeholder="Nama sekolah / NPSN...">
                <button type="submit" class="btn btn-primary btn-sm">Cari <?= $lockedJenjang !== '' ? esc($lockedJenjang) : 'Sekolah' ?></button>
            </form>

            <form id="formPullContacted" method="post" action="<?= site_url('gtm/database/pull-contacted') ?>" style="display:none;">
                <?= csrf_field() ?>
                <input type="hidden" name="provinsi" value="<?= esc($filters['provinsi']) ?>">
                <input type="hidden" name="kota" value="<?= esc($filters['kota']) ?>">
                <input type="hidden" name="jenjang" value="<?= esc($filters['jenjang']) ?>">
                <input type="hidden" name="status" value="<?= esc($filters['status']) ?>">
                <input type="hidden" name="data_source" value="<?= esc($filters['data_source'] ?? '') ?>">
                <input type="hidden" name="q" value="<?= esc($filters['q']) ?>">
            </form>

            <form method="post" action="<?= site_url('gtm/database/pull') ?>">
                <?= csrf_field() ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                    <span style="font-size:13px; color:var(--text-muted);">
                        Ditemukan <strong><?= number_format((int) $result['total'], 0, ',', '.') ?></strong> sekolah &bull; Halaman <?= (int) $result['page'] ?> / <?= (int) $result['total_pages'] ?>
                    </span>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="submit" class="btn btn-primary btn-sm">+ Tarik Terpilih ke Dashboard GTM</button>
                        <button type="submit" form="formPullContacted" class="btn btn-outline btn-sm">Sinkron Semua Berkontak ke Dashboard GTM &rarr;</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                        <tr>
                            <th style="width:34px;"><input type="checkbox" id="chkAllSchools" aria-label="Pilih semua"></th>
                            <th>NPSN</th>
                            <th>Nama Sekolah</th>
                            <th>Jenjang &amp; Wilayah</th>
                            <th>Jumlah Siswa</th>
                            <th>Email &amp; No. WhatsApp</th>
                            <th>Aksi &amp; Status CRM</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($result['rows'] === []): ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:24px; color:var(--text-muted);">Tidak ada sekolah yang cocok dengan filter tersebut.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($result['rows'] as $row): ?>
                            <?php
                            $npsn      = (string) ($row['npsn'] ?? '');
                            $crmRow    = $existingMap[$npsn] ?? null;
                            $crmLeadId = is_array($crmRow) ? (int) $crmRow['id'] : null;
                            $wa        = trim((string) ($row['telepon_wa'] ?? ''));
                            $email     = trim((string) ($row['email'] ?? ''));
                            $pic       = trim((string) ($row['nama_kontak'] ?? ''));
                            $jab       = trim((string) ($row['jabatan'] ?? ''));
                            $jmlSiswa  = (int) ($row['jumlah_siswa'] ?? 0);
                            $googleQ   = urlencode(trim($row['nama_sekolah'] . ' ' . $row['kabupaten_kota'] . ' email whatsapp'));
                            $extId     = trim((string) ($row['external_id'] ?? ''));
                            $srcKey    = strtolower(trim((string) ($row['data_source'] ?? 'python_scraper')));
                            $srcBadge  = match ($srcKey) {
                                'google_maps' => ['label' => 'Google Maps', 'style' => 'background:#dcfce7; color:#166534; border:1px solid #86efac;'],
                                'python_maps' => ['label' => 'Scraper Python + Maps', 'style' => 'background:#ede9fe; color:#5b21b6; border:1px solid #c4b5fd;'],
                                default       => ['label' => 'Scraper Python', 'style' => 'background:#f1f5f9; color:#334155; border:1px solid #cbd5e1;'],
                            };
                            ?>
                            <tr>
                                <td>
                                    <?php if ($crmLeadId === null): ?>
                                        <input type="checkbox" name="npsns[]" value="<?= esc($npsn) ?>" class="chk-school">
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code><?= esc($npsn) ?></code><br>
                                    <span style="display:inline-block; margin-top:4px; padding:2px 7px; border-radius:999px; font-size:10.5px; font-weight:600; white-space:nowrap; <?= $srcBadge['style'] ?>">
                                        <?= esc($srcBadge['label']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= esc($row['nama_sekolah']) ?></strong><br>
                                    <small style="color:var(--text-muted);"><?= esc($row['alamat_jalan'] ?: '-') ?></small>
                                </td>
                                <td style="font-size:12.5px;">
                                    <span class="badge badge-info"><?= esc($row['jenjang']) ?></span>
                                    <span class="badge <?= ($row['status_code'] ?? '') === 'S' ? 'badge-warning' : 'badge-secondary' ?>"><?= esc($row['status_label']) ?></span><br>
                                    <span><?= esc($row['kabupaten_kota']) ?></span><br>
                                    <small style="color:var(--text-muted);"><?= esc($row['propinsi']) ?></small>
                                </td>
                                <td style="font-size:12.5px; white-space:nowrap;">
                                    <?php if ($jmlSiswa > 0): ?>
                                        <strong><?= number_format($jmlSiswa, 0, ',', '.') ?></strong> siswa
                                        <?php if ($jmlSiswa >= 150 && $jmlSiswa <= 800): ?>
                                            <br><span class="badge badge-success" style="font-size:11px;">Beachhead 150-800</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);"><em>Belum diisi</em></span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:12.5px; min-width:190px;">
                                    <?php if ($wa !== ''): ?>
                                        <?php
                                        $waDigits = \App\Libraries\GtmLeadService::normalizePhone($wa);
                                        $waText   = \App\Libraries\GtmLeadService::buildDefaultWhatsappOpening((string) ($row['nama_sekolah'] ?? ''));
                                        $waHref   = 'https://wa.me/' . rawurlencode($waDigits !== '' ? $waDigits : $wa) . '?text=' . rawurlencode($waText);
                                        ?>
                                        <div>
                                            WA: <a href="<?= esc($waHref) ?>" target="_blank" rel="noopener"><strong><?= esc($wa) ?></strong></a>
                                        </div>
                                    <?php else: ?>
                                        <div style="color:var(--text-muted);">WA: <em>Belum diisi</em></div>
                                    <?php endif; ?>

                                    <?php if ($email !== ''): ?>
                                        <div>
                                            Email: <a href="mailto:<?= esc($email) ?>"><?= esc($email) ?></a>
                                        </div>
                                    <?php else: ?>
                                        <div style="color:var(--text-muted);">Email: <em>Belum diisi</em></div>
                                    <?php endif; ?>

                                    <?php if ($pic !== '' || $jab !== ''): ?>
                                        <small style="color:var(--text-muted);">
                                            <?= esc($pic !== '' ? $pic : '-') ?><?= $jab !== '' ? ' (' . esc($jab) . ')' : '' ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display:flex; flex-direction:column; gap:5px; align-items:flex-start;">
                                        <button
                                            type="button"
                                            class="btn btn-outline btn-sm btn-open-enrich"
                                            data-npsn="<?= esc($npsn) ?>"
                                            data-nama="<?= esc($row['nama_sekolah']) ?>"
                                            data-wa="<?= esc($wa) ?>"
                                            data-email="<?= esc($email) ?>"
                                            data-kontak="<?= esc($pic) ?>"
                                            data-jabatan="<?= esc($jab) ?>"
                                            data-siswa="<?= $jmlSiswa > 0 ? $jmlSiswa : '' ?>"
                                        >
                                            Isi Siswa / Email / WA
                                        </button>
                                        <div style="display:flex; gap:6px; flex-wrap:wrap; font-size:11.5px;">
                                            <a href="https://www.google.com/search?q=<?= $googleQ ?>" target="_blank" rel="noopener">Cari Google</a>
                                            <?php if ($srcKey === 'google_maps'): ?>
                                                <span>&bull;</span>
                                                <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode(trim($row['nama_sekolah'] . ' ' . $row['kabupaten_kota'])) ?>" target="_blank" rel="noopener">Google Maps</a>
                                            <?php elseif ($extId !== ''): ?>
                                                <span>&bull;</span>
                                                <a href="https://sekolah.data.kemendikdasmen.go.id/index.php/chome/profil/<?= esc($extId) ?>" target="_blank" rel="noopener">Sekolah Kita</a>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($crmLeadId !== null): ?>
                                            <a href="<?= site_url('gtm/leads/' . $crmLeadId) ?>" class="badge badge-success">Sudah di CRM &rarr;</a>
                                        <?php else: ?>
                                            <span style="font-size:11.5px; color:var(--text-muted);">Belum ditarik ke CRM</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>

            <?php if ((int) $result['total_pages'] > 1): ?>
                <?php
                $qParams = [
                    'provinsi'    => $filters['provinsi'],
                    'kota'        => $filters['kota'],
                    'status'      => $filters['status'],
                    'has_contact' => $filters['has_contact'] ?? '',
                    'data_source' => $filters['data_source'] ?? '',
                    'q'           => $filters['q'],
                ];
                if ($lockedJenjang === '') {
                    $qParams['jenjang'] = $filters['jenjang'];
                }
                $qBase   = http_build_query($qParams);
                $curPage = (int) $result['page'];
                $totPage = (int) $result['total_pages'];
                ?>
                <div style="display:flex; gap:8px; justify-content:flex-end; align-items:center; margin-top:14px;">
                    <?php if ($curPage > 1): ?>
                        <a href="<?= site_url($baseRoute . '?' . $qBase . '&page=' . ($curPage - 1)) ?>" class="btn btn-outline btn-sm">&larr; Sebelumnya</a>
                    <?php endif; ?>
                    <span style="font-size:13px; color:var(--text-muted);">Hal <?= $curPage ?> / <?= $totPage ?></span>
                    <?php if ($curPage < $totPage): ?>
                        <a href="<?= site_url($baseRoute . '?' . $qBase . '&page=' . ($curPage + 1)) ?>" class="btn btn-outline btn-sm">Berikutnya &rarr;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Quick-Edit Email & WhatsApp Sekolah -->
<div id="modalEnrich" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div class="card" style="width:100%; max-width:500px; margin:0 auto;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
            <h3 id="enrichTitle" style="margin:0; font-size:16px;">Lengkapi Email &amp; No. WhatsApp</h3>
            <button type="button" id="btnCloseEnrich" class="btn btn-outline btn-sm">&times;</button>
        </div>
        <div class="card-body">
            <form method="post" action="<?= site_url('gtm/database/enrich') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="npsn" id="enrichNpsn">
                <div style="margin-bottom:10px;">
                    <label class="form-label">No. WhatsApp / Telepon Sekolah</label>
                    <input type="text" name="telepon_wa" id="enrichWa" class="form-control" placeholder="0812xxxx atau 62812xxxx">
                </div>
                <div style="margin-bottom:10px;">
                    <label class="form-label">Email Resmi Sekolah / PIC</label>
                    <input type="email" name="email" id="enrichEmail" class="form-control" placeholder="tu@sekolah.sch.id">
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:10px;">
                    <div>
                        <label class="form-label">Nama Kontak PIC</label>
                        <input type="text" name="nama_kontak" id="enrichKontak" class="form-control" placeholder="Bpk./Ibu...">
                    </div>
                    <div>
                        <label class="form-label">Jabatan</label>
                        <input type="text" name="jabatan" id="enrichJabatan" class="form-control" placeholder="Kepsek / Bendahara / TU">
                    </div>
                </div>
                <div style="margin-bottom:14px;">
                    <label class="form-label">Perkiraan Jumlah Siswa</label>
                    <input type="number" name="jumlah_siswa" id="enrichSiswa" class="form-control" min="0" placeholder="misal: 350">
                </div>
                <div style="display:flex; gap:8px; justify-content:flex-end;">
                    <button type="button" id="btnCancelEnrich" class="btn btn-outline btn-sm">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Kontak Sekolah</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
var chkAll = document.getElementById('chkAllSchools');
if (chkAll) {
    chkAll.addEventListener('change', function () {
        document.querySelectorAll('.chk-school').forEach(function (c) {
            c.checked = chkAll.checked;
        });
    });
}

var modalEnrich = document.getElementById('modalEnrich');
function closeEnrichModal() {
    if (modalEnrich) modalEnrich.style.display = 'none';
}
document.querySelectorAll('.btn-open-enrich').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('enrichTitle').textContent = 'Kontak: ' + (btn.dataset.nama || '');
        document.getElementById('enrichNpsn').value = btn.dataset.npsn || '';
        document.getElementById('enrichWa').value = btn.dataset.wa || '';
        document.getElementById('enrichEmail').value = btn.dataset.email || '';
        document.getElementById('enrichKontak').value = btn.dataset.kontak || '';
        document.getElementById('enrichJabatan').value = btn.dataset.jabatan || '';
        document.getElementById('enrichSiswa').value = btn.dataset.siswa || '';
        if (modalEnrich) modalEnrich.style.display = 'flex';
    });
});
var btnClose = document.getElementById('btnCloseEnrich');
var btnCancel = document.getElementById('btnCancelEnrich');
if (btnClose) btnClose.addEventListener('click', closeEnrichModal);
if (btnCancel) btnCancel.addEventListener('click', closeEnrichModal);
</script>
<?= $this->endSection() ?>
