<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Besok Berakhir — Trial {{nama_produk}}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1e293b;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6fb;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#ffffff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden;">
          <tr>
            <td style="background-color:#dc2626;padding:24px 28px;color:#ffffff;">
              <p style="margin:0 0 6px 0;font-size:12px;letter-spacing:0.6px;text-transform:uppercase;color:#fecaca;font-weight:600;">Pengingat H-1 • {{nama_produk}}</p>
              <h1 style="margin:0;font-size:21px;line-height:1.35;font-weight:700;color:#ffffff;">Besok Masa Trial {{nama}} Berakhir!</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <p style="margin:0 0 14px 0;font-size:15px;line-height:1.6;">Halo Tim <strong>{{nama}}</strong>,</p>
              <p style="margin:0 0 16px 0;font-size:15px;line-height:1.6;">Ini adalah pengingat terakhir bahwa akses Trial Gratis Anda akan berakhir besok pada <strong>{{tanggal_expired}}</strong>.</p>
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fef2f2;border:1px solid #fecaca;border-radius:8px;margin:0 0 20px 0;">
                <tr>
                  <td style="padding:16px 18px;">
                    <p style="margin:0 0 6px 0;font-size:14px;font-weight:700;color:#991b1b;">Catatan Penting (Tanpa Auto-Debit):</p>
                    <p style="margin:0;font-size:14px;line-height:1.6;color:#7f1d1d;">Anjana <strong>tidak pernah melakukan penagihan atau auto-debit otomatis</strong> setelah trial berakhir. Aktivasi paket Pro Full sepenuhnya hanya dilakukan atas persetujuan sekolah Anda.</p>
                  </td>
                </tr>
              </table>
              <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 18px 0;">
                <tr>
                  <td style="border-radius:8px;background-color:#2563eb;">
                    <a href="{{link_upgrade}}" style="display:inline-block;padding:13px 24px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">Aktifkan Paket Pro Full Sekarang</a>
                  </td>
                </tr>
              </table>
              <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">Masuk ke portal sekolah Anda: <a href="{{link_app}}" style="color:#2563eb;text-decoration:underline;">{{link_app}}</a></p>
            </td>
          </tr>
          <tr>
            <td style="background-color:#f8fafc;padding:16px 28px;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.5;color:#64748b;">
              Email pengingat H-1 dari {{nama_produk}} • Trial berakhir {{tanggal_expired}}.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
