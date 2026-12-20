<?php

namespace App\Commands;

use App\Libraries\TrialEmailService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Command harian (Cron Job disarankan pukul 09.00 WIB) untuk memproses email lifecycle Trial 14 hari.
 */
class SendTrialReminders extends BaseCommand
{
    protected $group       = 'Anjana';
    protected $name        = 'anjana:send-trial-reminders';
    protected $description = 'Mengirim email otomatis siklus Trial 14 hari (welcome, day_7, h_minus_3, h_minus_1, expired) untuk tenant sekolah.';
    protected $usage       = 'anjana:send-trial-reminders [--dry-run] [--now "YYYY-MM-DD HH:MM:SS"]';
    protected $arguments   = [];
    protected $options     = [
        '--dry-run' => 'Simulasi tanpa mengirim email ke Resend dan tanpa mengubah database.',
        '--now'     => 'Override timestamp evaluasi (format YYYY-MM-DD HH:MM:SS) untuk simulasi harian.',
    ];

    public function run(array $params)
    {
        $dryRun = array_key_exists('dry-run', $params) || CLI::getOption('dry-run') !== null;
        $nowOpt = CLI::getOption('now');
        $nowTs  = null;

        if (is_string($nowOpt) && trim($nowOpt) !== '') {
            $parsed = strtotime(trim($nowOpt));
            if ($parsed === false) {
                CLI::error('Format opsi --now tidak valid. Gunakan "YYYY-MM-DD HH:MM:SS".');

                return EXIT_ERROR;
            }
            $nowTs = $parsed;
        }

        $evalTime = date('Y-m-d H:i:s', $nowTs ?? time());
        CLI::write('[Anjana Trial Email] Mulai evaluasi pada ' . $evalTime . ($dryRun ? ' (DRY-RUN)' : ''), 'cyan');

        $service = new TrialEmailService();
        $summary = $service->processDueReminders($dryRun, $nowTs);

        if (! $dryRun) {
            try {
                $tgSum = (new \App\Libraries\TelegramNotifier())->runDailyDigestAndRescue($nowTs, false);
                CLI::write(sprintf(
                    '[Anjana Telegram] rescue_sent=%d | digest_sent=%s | expiring=%d | pending_orders=%d',
                    (int) ($tgSum['rescue_sent'] ?? 0),
                    ! empty($tgSum['digest_sent']) ? 'yes' : 'no',
                    (int) ($tgSum['expiring_count'] ?? 0),
                    (int) ($tgSum['pending_orders'] ?? 0)
                ), 'cyan');
            } catch (\Throwable $e) {
                CLI::error('[Anjana Telegram] Gagal memproses rescue/digest: ' . $e->getMessage());
            }
        }

        foreach ($summary['results'] as $item) {
            $label = sprintf(
                'School #%d | Stage: %s | Email: %s',
                (int) ($item['school_id'] ?? 0),
                (string) ($item['stage'] ?? '-'),
                (string) ($item['email'] ?? '-')
            );

            if (! empty($item['ok'])) {
                $suffix = ! empty($item['dry_run']) ? '[DRY-RUN OK]' : '[SENT id=' . ($item['id'] ?? '-') . ']';
                CLI::write('  ✓ ' . $label . ' ' . $suffix, 'green');
            } elseif (! empty($item['skipped'])) {
                CLI::write('  • ' . $label . ' [SKIPPED: ' . ($item['error'] ?? '-') . ']', 'yellow');
            } else {
                CLI::error('  ✗ ' . $label . ' [FAILED: ' . ($item['error'] ?? '-') . ']');
            }
        }

        CLI::newLine();
        CLI::write(
            sprintf(
                'Ringkasan: checked=%d | due=%d | sent=%d | skipped=%d | failed=%d',
                (int) $summary['checked'],
                (int) $summary['due'],
                (int) $summary['sent'],
                (int) $summary['skipped'],
                (int) $summary['failed']
            ),
            'white'
        );

        return ((int) $summary['failed'] > 0) ? EXIT_ERROR : EXIT_SUCCESS;
    }
}
