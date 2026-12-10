<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Selamat Datang di {{nama_produk}}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1e293b;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6fb;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#ffffff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden;">
          <tr>
            <td style="background-color:#1e3a8a;padding:24px 28px;color:#ffffff;">
              <p style="margin:0 0 6px 0;font-size:12px;letter-spacing:0.6px;text-transform:uppercase;color:#bfdbfe;font-weight:600;">{{nama_produk}}</p>
              <h1 style="margin:0;font-size:22px;line-height:1.35;font-weight:700;color:#ffffff;">Selamat Datang, {{nama}}!</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <p style="margin:0 0 14px 0;font-size:15px;line-height:1.6;">Halo Tim Admin <strong>{{nama}}</strong>,</p>
              <p style="margin:0 0 16px 0;font-size:15px;line-height:1.6;">Masa <strong>Trial Gratis 14 hari</strong> sekolah Anda di <strong>{{nama_produk}}</strong> sudah aktif hingga <strong>{{tanggal_expired}}</strong>.</p>
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;margin:0 0 20px 0;">
                <tr>
                  <td style="padding:16px 18px;">
                    <p style="margin:0 0 8px 0;font-size:14px;font-weight:700;color:#0f172a;">Quick Win 1 Menit Pertama:</p>
                    <ol style="margin:0;padding-left:18px;font-size:14px;line-height:1.7;color:#334155;">
                      <li>Login ke portal sekolah Anda dan lengkapi logo serta profil resmi sekolah.</li>
                      <li>Aktifkan gelombang PPDB atau tambahkan data kelas &amp; guru pertama Anda.</li>
                      <li>Bagikan link portal PPDB atau mulai kelola jadwal &amp; nilai dalam satu dashboard.</li>
                    </ol>
                  </td>
                </tr>
              </table>
              <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 20px 0;">
                <tr>
                  <td style="border-radius:8px;background-color:#2563eb;">
                    <a href="{{link_app}}" style="display:inline-block;padding:12px 24px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">Masuk ke Portal Sekolah</a>
                  </td>
                </tr>
              </table>
              <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">Ingin melihat opsi paket penuh sejak awal? Anda bisa mengecek detailnya di <a href="{{link_upgrade}}" style="color:#2563eb;text-decoration:underline;">halaman langganan sekolah</a>.</p>
            </td>
          </tr>
          <tr>
            <td style="background-color:#f8fafc;padding:16px 28px;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.5;color:#64748b;">
              Email otomatis dari {{nama_produk}} • Masa trial aktif s.d. {{tanggal_expired}}.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
