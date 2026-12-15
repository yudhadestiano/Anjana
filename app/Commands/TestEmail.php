<?php

namespace App\Commands;

use App\Libraries\ResendMailer;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Menguji koneksi dan pengiriman email live melalui SMTP Hostinger (onboarding@anjana.id).
 */
class TestEmail extends BaseCommand
{
    protected $group       = 'Anjana';
    protected $name        = 'anjana:test-email';
    protected $description = 'Mengirim email uji coba melalui konfigurasi SMTP Hostinger (onboarding@anjana.id).';
    protected $usage       = 'anjana:test-email <email_tujuan>';
    protected $arguments   = [
        'email_tujuan' => 'Alamat email penerima untuk pengujian SMTP.',
    ];

    public function run(array $params)
    {
        $to = trim((string) ($params[0] ?? ''));
        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            CLI::error('Masukkan alamat email tujuan yang valid. Contoh: php spark anjana:test-email nama@gmail.com');

            return EXIT_ERROR;
        }

        $mailer = new ResendMailer();
        CLI::write('From     : ' . $mailer->getDefaultFrom());
        CLI::write('Reply-To : ' . $mailer->getDefaultReplyTo());
        CLI::write('SMTP siap: ' . ($mailer->isSmtpConfigured() ? 'YA (Hostinger SMTP)' : 'BELUM (isi SMTP_PASS di .env)'));

        $res = $mailer->send(
            $to,
            'Uji Pengiriman Email SMTP — Anjana (' . date('Y-m-d H:i:s') . ')',
            '<p>Halo,</p><p>Ini adalah email uji coba dari sistem <strong>Anjana Sekolah</strong> menggunakan <code>onboarding@anjana.id</code> via Hostinger SMTP (SSL port 465).</p>',
            ['text' => 'Uji pengiriman email Anjana Sekolah via onboarding@anjana.id (Hostinger SMTP SSL port 465).']
        );

        if (! empty($res['ok'])) {
            CLI::write('[BERHASIL] Email uji coba terkirim ke ' . $to . ' (driver: ' . ($res['driver'] ?? 'unknown') . ').', 'green');

            return EXIT_SUCCESS;
        }

        CLI::error('[GAGAL] ' . (string) ($res['error'] ?? 'Gagal mengirim email.'));

        return EXIT_ERROR;
    }
}
