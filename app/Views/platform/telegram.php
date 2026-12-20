<?= $this->extend('layouts/platform') ?>

<?= $this->section('content') ?>
<?php
$tg             = $tg ?? [];
$isConfigured   = trim((string) ($tg['bot_token'] ?? '')) !== '' && trim((string) ($tg['chat_id'] ?? '')) !== '';
$lastStatus     = trim((string) ($tg['last_status'] ?? ''));
$lastAt         = trim((string) ($tg['last_at'] ?? ''));
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <div>
                    <h3 style="margin:0;">Konfigurasi Bot Telegram Owner</h3>
                    <small style="color:var(--text-muted);">Terima alert instan di Telegram setiap ada sekolah Trial baru atau yang mencoba Portal Demo.</small>
                </div>
                <span class="badge <?= ($isConfigured && ! empty($tg['enabled'])) ? 'badge-success' : 'badge-warning' ?>">
                    <?= ($isConfigured && ! empty($tg['enabled'])) ? 'Terhubung & Aktif' : ($isConfigured ? 'Nonaktif' : 'Belum Dikonfigurasi') ?>
                </span>
            </div>

            <div class="card-body">
                <form method="post" action="<?= site_url('platform/telegram/save') ?>" id="anjanaTgForm">
                    <?= csrf_field() ?>

                    <div class="form-group" style="margin-bottom:16px;">
                        <label style="display:flex; align-items:center; gap:10px; font-weight:700; cursor:pointer;">
                            <input type="checkbox" name="telegram_enabled" value="1" <?= ! empty($tg['enabled']) ? 'checked' : '' ?>>
                            <span>Aktifkan Notifikasi Telegram Real-Time</span>
                        </label>
                    </div>

                    <div class="form-group" style="margin-bottom:14px;">
                        <label for="telegram_bot_token">Telegram Bot Token (dari @BotFather)</label>
                        <div style="display:flex; gap:8px;">
                            <input
                                type="password"
                                id="telegram_bot_token"
                                name="telegram_bot_token"
                                class="form-control"
                                value="<?= esc((string) ($tg['bot_token'] ?? '')) ?>"
                                placeholder="Contoh: 7123456789:AAHxxxxxxxxxxxxxxxxxxxxxxxx"
                                autocomplete="off">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="toggleTgTokenBtn" style="white-space:nowrap;">Lihat</button>
                        </div>
                        <small style="color:var(--text-muted);">Opsional: bisa juga diisi lewat variabel <code>TELEGRAM_BOT_TOKEN</code> di file <code>.env</code>.</small>
                    </div>

                    <div class="form-group" style="margin-bottom:18px;">
                        <label for="telegram_chat_id">Telegram Chat ID Tujuan</label>
                        <input
                            type="text"
                            id="telegram_chat_id"
                            name="telegram_chat_id"
                            class="form-control"
                            value="<?= esc((string) ($tg['chat_id'] ?? '')) ?>"
                            placeholder="Contoh: 987654321 atau -1001234567890"
                            autocomplete="off">
                        <small style="color:var(--text-muted);">Chat ID pribadi Anda (angka) atau ID grup tim sales (diawali tanda minus <code>-100...</code>).</small>
                    </div>

                    <div style="background:var(--surface-subtle, #f8fafc); border:1px solid var(--border, #e2e8f0); border-radius:12px; padding:14px 16px; margin-bottom:18px;">
                        <div style="font-weight:700; font-size:13.5px; margin-bottom:10px;">Jenis Kejadian yang Dikirim ke Telegram:</div>

                        <label style="display:flex; align-items:flex-start; gap:10px; margin-bottom:9px; cursor:pointer;">
                            <input type="checkbox" name="telegram_notify_register" value="1" <?= ! empty($tg['notify_register']) ? 'checked' : '' ?> style="margin-top:3px;">
                            <span>
                                <strong>Pendaftaran Sekolah / Trial Baru</strong><br>
                                <small style="color:var(--text-muted);">Saat sekolah mengisi formulir <code>/daftar-sekolah</code> (lengkap dengan link klik WhatsApp <code>wa.me</code> &amp; paket dipilih).</small>
                            </span>
                        </label>

                        <label style="display:flex; align-items:flex-start; gap:10px; margin-bottom:9px; cursor:pointer;">
                            <input type="checkbox" name="telegram_notify_verify" value="1" <?= ! empty($tg['notify_verify']) ? 'checked' : '' ?> style="margin-top:3px;">
                            <span>
                                <strong>Aktivasi Email Trial Berhasil</strong><br>
                                <small style="color:var(--text-muted);">Saat sekolah klik link verifikasi email sehingga masa Trial 14 Hari resmi mulai berjalan.</small>
                            </span>
                        </label>

                        <label style="display:flex; align-items:flex-start; gap:10px; margin-bottom:9px; cursor:pointer;">
                            <input type="checkbox" name="telegram_notify_demo_login" value="1" <?= ! empty($tg['notify_demo_login']) ? 'checked' : '' ?> style="margin-top:3px;">
                            <span>
                                <strong>Ada Pengunjung Mencoba Portal Demo (1-Klik Demo / Default)</strong><br>
                                <small style="color:var(--text-muted);">Saat calon klien masuk ke Portal Demo <code>s/default/login</code> sebagai Admin, Finance, Guru, Siswa, atau PPDB.</small>
                            </span>
                        </label>

                        <label style="display:flex; align-items:flex-start; gap:10px; margin-bottom:9px; cursor:pointer;">
                            <input type="checkbox" name="telegram_notify_trial_login" value="1" <?= ! empty($tg['notify_trial_login']) ? 'checked' : '' ?> style="margin-top:3px;">
                            <span>
                                <strong>Aktivitas Login Sekolah Berstatus Trial</strong><br>
                                <small style="color:var(--text-muted);">Saat admin/guru dari sekolah yang masih dalam masa Trial login ke portal mereka.</small>
                            </span>
                        </label>

                        <label style="display:flex; align-items:flex-start; gap:10px; margin-bottom:9px; cursor:pointer;">
                            <input type="checkbox" name="telegram_notify_payment" value="1" <?= ! empty($tg['notify_payment']) ? 'checked' : '' ?> style="margin-top:3px;">
                            <span>
                                <strong>Bukti Transfer &amp; Pembayaran Sukses</strong><br>
                                <small style="color:var(--text-muted);">Kirim foto/PDF bukti bayar saat sekolah upload di menu Langganan serta alert saat order lunas/aktif.</small>
                            </span>
                        </label>

                        <label style="display:flex; align-items:flex-start; gap:10px; margin-bottom:0; cursor:pointer;">
                            <input type="checkbox" name="telegram_notify_rescue" value="1" <?= ! empty($tg['notify_rescue']) ? 'checked' : '' ?> style="margin-top:3px;">
                            <span>
                                <strong>Rescue Pending Verifikasi (&gt;30 Menit) &amp; Ringkasan Harian</strong><br>
                                <small style="color:var(--text-muted);">Peringatan sekolah yang belum klik link email verifikasi &amp; ringkasan trial menjelang berakhir (H-3 s.d. H-0).</small>
                            </span>
                        </label>
                    </div>

                    <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                        <button type="submit" class="btn btn-primary">Simpan Pengaturan Telegram</button>
                    </div>
                </form>

                <hr style="margin:18px 0;">

                <form method="post" action="<?= site_url('platform/telegram/test') ?>" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
                    <?= csrf_field() ?>
                    <div>
                        <strong style="font-size:13.5px;">Uji Coba Koneksi Bot</strong><br>
                        <small style="color:var(--text-muted);">Simpan terlebih dahulu di atas, lalu klik tombol di kanan untuk tes kirim pesan ke Telegram Anda.</small>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm">Kirim Pesan Uji Coba &rarr;</button>
                </form>

                <form method="post" action="<?= site_url('platform/telegram/digest') ?>" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding-top:12px; border-top:1px dashed var(--border, #cbd5e1);">
                    <?= csrf_field() ?>
                    <div>
                        <strong style="font-size:13.5px;">Rescue Pending &amp; Ringkasan Trial Harian</strong><br>
                        <small style="color:var(--text-muted);">Kirim ringkasan sekolah belum verifikasi (&gt;30 menit), order pending, &amp; Trial H-3 ke Telegram sekarang.</small>
                    </div>
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Kirim Ringkasan Sekarang</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card" style="margin-bottom:16px;">
            <div class="card-header">
                <h3 style="margin:0;">Panduan Setup 2 Menit</h3>
            </div>
            <div class="card-body" style="font-size:13.5px; line-height:1.65;">
                <ol style="padding-left:18px; margin:0;">
                    <li style="margin-bottom:8px;">Buka Telegram, cari akun resmi <strong>@BotFather</strong>, lalu kirim perintah <code>/newbot</code>.</li>
                    <li style="margin-bottom:8px;">Beri nama bot (contoh: <em>Anjana Notif Bot</em>) dan username berakhiran <code>bot</code> (contoh: <code>anjana_notif_bot</code>). Salin <strong>HTTP API Token</strong> ke kolom Bot Token.</li>
                    <li style="margin-bottom:8px;">Cari username bot baru Anda di Telegram lalu klik <strong>Start</strong> (<code>/start</code>). <em>Wajib dilakukan agar bot diizinkan mengirim chat kepada Anda.</em></li>
                    <li style="margin-bottom:8px;">Untuk mengetahui <strong>Chat ID</strong> Anda, chat ke <strong>@userinfobot</strong> (atau @RawDataBot) dan salin angka <code>Id</code> Anda ke kolom Chat ID.</li>
                    <li>Klik <strong>Simpan Pengaturan Telegram</strong> lalu tekan <strong>Kirim Pesan Uji Coba</strong>.</li>
                </ol>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 style="margin:0;">Status Pengiriman Terakhir</h3>
            </div>
            <div class="card-body" style="font-size:13.5px;">
                <?php if ($lastStatus !== ''): ?>
                    <div style="padding:10px 12px; border-radius:10px; background:var(--surface-subtle, #f8fafc); border:1px solid var(--border, #e2e8f0);">
                        <strong><?= esc($lastStatus) ?></strong><br>
                        <small style="color:var(--text-muted);">Terakhir dicatat: <?= esc($lastAt !== '' ? $lastAt : '-') ?></small>
                    </div>
                <?php else: ?>
                    <p style="margin:0; color:var(--text-muted);">Belum ada percobaan pengiriman notifikasi Telegram.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('toggleTgTokenBtn');
    var inp = document.getElementById('telegram_bot_token');
    if (btn && inp) {
        btn.addEventListener('click', function () {
            var isPwd = inp.type === 'password';
            inp.type = isPwd ? 'text' : 'password';
            btn.textContent = isPwd ? 'Sembunyikan' : 'Lihat';
        });
    }
});
</script>
<?= $this->endSection() ?>
