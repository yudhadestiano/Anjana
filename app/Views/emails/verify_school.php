<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email Pendaftaran Sekolah — Anjana</title>
</head>
<body style="margin:0; padding:0; background:#F4F7FC; font-family:'Segoe UI', Arial, sans-serif; color:#0F172A;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#F4F7FC; padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:560px; background:#ffffff; border-radius:16px; border:1px solid #E2E8F0; overflow:hidden;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#19377D,#2563EB); padding:26px 28px; color:#ffffff;">
                            <div style="font-size:13px; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; opacity:0.85;">Anjana SaaS Sekolah</div>
                            <h1 style="margin:6px 0 0; font-size:22px; font-weight:800; color:#ffffff;">Aktivasi Akun Sekolah Anda</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px; font-size:15px; line-height:1.6;">
                                Halo tim administrator <strong><?= esc($namaSekolah) ?></strong>,
                            </p>
                            <p style="margin:0 0 16px; font-size:14.5px; line-height:1.6; color:#334155;">
                                Terima kasih telah mendaftarkan <strong><?= esc($namaSekolah) ?></strong> pada paket <strong><?= esc($planName) ?></strong>.
                                Untuk mengaktifkan portal sekolah Anda (<code>/s/<?= esc($slug) ?>/login</code>) beserta masa uji coba <strong><?= (int) $trialDays ?> hari</strong>, silakan klik tombol aktivasi di bawah ini:
                            </p>

                            <div style="text-align:center; margin:26px 0;">
                                <a href="<?= esc($verifyUrl) ?>"
                                   style="display:inline-block; padding:14px 28px; background:#fe551f; color:#ffffff; text-decoration:none; border-radius:12px; font-weight:700; font-size:15px;">
                                    Aktivasi Akun Sekolah Sekarang
                                </a>
                            </div>

                            <div style="padding:14px 16px; border-radius:12px; background:#FFFBEB; border:1px solid #FDE68A; font-size:13px; color:#92400E; margin-bottom:18px;">
                                <strong>Penting:</strong> Tautan aktivasi ini berlaku selama <strong>24 jam</strong> sejak pendaftaran dikirim. Akun belum dapat digunakan untuk login sebelum Anda mengeklik tautan aktivasi.
                            </div>

                            <p style="margin:0 0 8px; font-size:12.5px; color:#64748B;">
                                Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:
                            </p>
                            <p style="margin:0; font-size:12px; word-break:break-all; color:#2563EB;">
                                <?= esc($verifyUrl) ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px; background:#F8FAFC; border-top:1px solid #E2E8F0; font-size:12px; color:#64748B; text-align:center;">
                            &copy; <?= date('Y') ?> Anjana Sekolah Portal &bull; Email otomatis, mohon tidak membalas.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
