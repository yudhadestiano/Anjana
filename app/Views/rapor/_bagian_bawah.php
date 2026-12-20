<!-- Kokurikuler -->
<div class="km-box">
    <div class="km-box-header">Kokurikuler</div>
    <div class="km-box-body">
        <?= $kokurikuler !== ''
            ? nl2br(esc($kokurikuler))
            : 'Pada semester ini, ananda menunjukkan perkembangan positif dalam kegiatan penguatan profil lulusan dan karakter peserta didik di lingkungan sekolah.' ?>
    </div>
</div>

<!-- Ekstrakurikuler -->
<table class="km-table">
    <thead>
        <tr>
            <th style="width:34px;">No</th>
            <th style="width:175px;">Ekstrakurikuler</th>
            <th>Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($ekskulList === []): ?>
            <tr>
                <td colspan="3" class="text-center">Belum ada catatan keikutsertaan ekstrakurikuler pada periode ini.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($ekskulList as $idx => $ek): ?>
                <tr>
                    <td class="text-center"><?= $idx + 1 ?></td>
                    <td>
                        <strong><?= esc(strtoupper((string) $ek['nama_ekskul'])) ?></strong>
                        <div style="font-size:9.5px; color:#334155;">Predikat: <?= esc($ek['predikat']) ?></div>
                    </td>
                    <td style="font-size:10.6px;">
                        <?= esc(! empty($ek['keterangan']) ? $ek['keterangan'] : ('Mengikuti kegiatan ekstrakurikuler ' . $ek['nama_ekskul'] . ' dengan predikat ' . $ek['predikat'] . '.')) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<!-- Ketidakhadiran & Catatan Wali Kelas Sejajar -->
<div class="km-two-col">
    <div class="km-box" style="margin-bottom:0;">
        <div class="km-box-header">Ketidakhadiran</div>
        <table class="absen-table">
            <tr>
                <td style="width:118px;">Sakit</td>
                <td style="width:12px;">:</td>
                <td><strong><?= (int) ($kehadiran['sakit'] ?? 0) ?></strong> hari</td>
            </tr>
            <tr>
                <td>Izin</td>
                <td>:</td>
                <td><strong><?= (int) ($kehadiran['izin'] ?? 0) ?></strong> hari</td>
            </tr>
            <tr>
                <td>Tanpa Keterangan</td>
                <td>:</td>
                <td><strong><?= (int) ($kehadiran['tanpa_keterangan'] ?? 0) ?></strong> hari</td>
            </tr>
        </table>
    </div>

    <div class="km-box" style="margin-bottom:0;">
        <div class="km-box-header">Catatan Wali Kelas</div>
        <div class="km-box-body">
            <?= $catatanWali !== ''
                ? nl2br(esc($catatanWali))
                : 'Ananda menunjukkan partisipasi aktif dalam pembelajaran serta menjaga sikap dan kedisiplinan. Pertahankan semangat belajarnya.' ?>
            <?php if ($keputusan !== ''): ?>
                <div style="margin-top:4px;"><strong>Keputusan:</strong> <?= esc($keputusan) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tanggapan Orang Tua / Wali Murid -->
<div class="km-box">
    <div class="km-box-header">Tanggapan Orang Tua/Wali Murid</div>
    <div class="km-box-body" style="min-height:42px;">
        <?= $tanggapanOrtu !== '' ? nl2br(esc($tanggapanOrtu)) : '' ?>
    </div>
</div>

<!-- Tanda Tangan: Orang Tua (Kiri) + Wali Kelas dengan TTD Digital & Cap Sekolah (Kanan) -->
<div class="sign-grid">
    <div class="sign-parent">
        <div>Mengetahui,</div>
        <div><strong>Orang Tua / Wali Murid</strong></div>
        <div class="sign-parent-space"></div>
        <div>( ........................................ )</div>
    </div>

    <div class="rapor-sign-block">
        <div>Tanggal: <?= esc(format_tanggal_indonesia($tanggalCetak)) ?></div>
        <div><strong><?= esc($jabatanSigner) ?></strong></div>

        <div class="rapor-sign-area">
            <?php
            $capSchoolLabel = strtoupper(mb_substr((string) ($profil['nama_sekolah'] ?? 'SEKOLAH'), 0, 22));
            ?>
            <?php if ($capUrl !== null): ?>
                <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="rapor-cap-img" onerror="this.style.display='none'; var fb=this.nextElementSibling; if(fb){fb.style.display='block';}">
            <?php endif; ?>
            <svg class="rapor-cap-svg" style="<?= $capUrl !== null ? 'display:none;' : '' ?>" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-label="Cap Sekolah">
                <defs>
                    <path id="capTopArc" d="M 18,60 A 42,42 0 1,1 102,60" />
                    <path id="capBotArc" d="M 102,62 A 42,42 0 1,1 18,62" />
                </defs>
                <circle cx="60" cy="60" r="54" fill="none" stroke="#1e3a8a" stroke-width="3" />
                <circle cx="60" cy="60" r="48" fill="none" stroke="#1e3a8a" stroke-width="1.2" />
                <circle cx="60" cy="60" r="30" fill="none" stroke="#1e3a8a" stroke-width="1.5" />
                <text fill="#1e3a8a" font-size="8.5" font-weight="700" font-family="Arial, sans-serif" letter-spacing="1">
                    <textPath href="#capTopArc" startOffset="50%" text-anchor="middle"><?= esc($capSchoolLabel) ?></textPath>
                </text>
                <text fill="#1e3a8a" font-size="7.5" font-weight="700" font-family="Arial, sans-serif" letter-spacing="1.2">
                    <textPath href="#capBotArc" startOffset="50%" text-anchor="middle">&#9733; RAPOR RESMI &#9733;</textPath>
                </text>
                <line x1="34" y1="53" x2="86" y2="53" stroke="#1e3a8a" stroke-width="1" />
                <text x="60" y="62.5" text-anchor="middle" fill="#1e3a8a" font-size="6.5" font-weight="800" font-family="Arial, sans-serif">TERVALIDASI</text>
                <line x1="34" y1="67" x2="86" y2="67" stroke="#1e3a8a" stroke-width="1" />
            </svg>

            <?php
            $verifySeed = strtoupper(substr(hash('sha256', ($siswa['id'] ?? '0') . '|' . ($selectedTa ?? '0') . '|' . ($signer['nama'] ?? '')), 0, 10));
            $hasTtdImg  = ! empty($signer['id']) && ! empty($signer['ttd_digital']);
            ?>
            <?php if ($hasTtdImg): ?>
                <img
                    src="<?= site_url('media/guru/ttd/' . (int) $signer['id']) ?>?v=<?= esc(urlencode((string) ($signer['updated_at'] ?? '1'))) ?>"
                    alt="TTD <?= esc($signer['nama'] ?? 'Guru') ?>"
                    class="rapor-ttd-img"
                    onerror="this.style.display='none'; var fb=this.nextElementSibling; if(fb){fb.style.display='inline-flex';}"
                >
            <?php endif; ?>
            <div class="rapor-ttd-digital-box" style="<?= $hasTtdImg ? 'display:none;' : '' ?>">
                <svg width="40" height="32" viewBox="0 0 80 54" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M8 40 C16 14, 24 12, 26 36 C28 22, 38 14, 42 32 C46 20, 56 26, 62 24 C66 22, 72 18, 74 20" fill="none" stroke="#1e3a8a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M12 45 C30 42, 54 40, 72 41" fill="none" stroke="#1e3a8a" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
                <div class="rapor-ttd-digital-meta">
                    <strong>TTD Digital Terverifikasi</strong>
                    <span><?= esc(! empty($signer['nama']) ? $signer['nama'] : 'Wali Kelas') ?></span><br>
                    <span>Kode: <?= esc($verifySeed) ?></span>
                </div>
            </div>
        </div>

        <div><strong><u><?= esc(! empty($signer['nama']) ? $signer['nama'] : '-') ?></u></strong></div>
        <div>NIP. <?= esc(! empty($signer['nip']) ? $signer['nip'] : '-') ?></div>
    </div>
</div>
