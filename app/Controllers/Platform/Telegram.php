<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Libraries\PlatformAuditLogger;
use App\Libraries\TelegramNotifier;

class Telegram extends BaseController
{
    public function index()
    {
        $notifier = new TelegramNotifier();

        return view('platform/telegram', [
            'title'      => 'Notifikasi Telegram Owner — Anjana',
            'activeMenu' => 'telegram',
            'tg'         => $notifier->getConfig(),
        ]);
    }

    public function save()
    {
        $rules = [
            'telegram_bot_token' => 'permit_empty|max_length[160]',
            'telegram_chat_id'   => 'permit_empty|max_length[80]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $botToken = trim((string) ($this->request->getPost('telegram_bot_token') ?? ''));
        $chatId   = trim((string) ($this->request->getPost('telegram_chat_id') ?? ''));

        $pairs = [
            'telegram_enabled'            => $this->request->getPost('telegram_enabled') === '1' ? '1' : '0',
            'telegram_bot_token'          => $botToken,
            'telegram_chat_id'            => $chatId,
            'telegram_notify_register'    => $this->request->getPost('telegram_notify_register') === '1' ? '1' : '0',
            'telegram_notify_verify'      => $this->request->getPost('telegram_notify_verify') === '1' ? '1' : '0',
            'telegram_notify_demo_login'  => $this->request->getPost('telegram_notify_demo_login') === '1' ? '1' : '0',
            'telegram_notify_trial_login' => $this->request->getPost('telegram_notify_trial_login') === '1' ? '1' : '0',
            'telegram_notify_payment'     => $this->request->getPost('telegram_notify_payment') === '1' ? '1' : '0',
            'telegram_notify_rescue'      => $this->request->getPost('telegram_notify_rescue') === '1' ? '1' : '0',
        ];

        (new TelegramNotifier())->saveSettings($pairs);

        PlatformAuditLogger::record(
            'telegram_settings_updated',
            'platform_settings',
            0,
            'Owner memperbarui pengaturan notifikasi Telegram (enabled=' . $pairs['telegram_enabled'] . ', chat_id=' . ($chatId !== '' ? $chatId : '-') . ').',
            null,
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/telegram'))
            ->with('success', 'Pengaturan notifikasi Telegram berhasil disimpan.');
    }

    public function test()
    {
        $notifier = new TelegramNotifier();
        $cfg      = $notifier->getConfig();

        $tokenInput  = trim((string) ($this->request->getPost('telegram_bot_token') ?? ''));
        $chatIdInput = trim((string) ($this->request->getPost('telegram_chat_id') ?? ''));
        $token       = $tokenInput !== '' ? $tokenInput : (string) $cfg['bot_token'];
        $chatId      = $chatIdInput !== '' ? $chatIdInput : (string) $cfg['chat_id'];

        if ($token === '' || $chatId === '') {
            return redirect()->to(site_url('platform/telegram'))
                ->with('error', 'Isi Bot Token dan Chat ID Telegram terlebih dahulu sebelum mengirim pesan uji coba.');
        }

        $msg = implode("\n", [
            "🔔 <b>TES NOTIFIKASI ANJANA BERHASIL!</b>",
            "",
            "Bot Telegram Anjana sudah terhubung ke akun Anda.",
            "Mulai sekarang, setiap ada pendaftaran Trial baru, verifikasi email, atau pengunjung mencoba Demo / sekolah Trial, notifikasi akan otomatis masuk ke sini.",
            "",
            "🕒 <b>Waktu Tes:</b> " . date('d/m/Y H:i:s') . " WIB",
        ]);

        $res = $notifier->sendMessage($msg, $token, $chatId, true);
        if (! empty($res['ok'])) {
            return redirect()->to(site_url('platform/telegram'))
                ->with('success', 'Pesan uji coba berhasil dikirim ke Telegram (Chat ID: ' . $chatId . '). Cek aplikasi Telegram Anda!');
        }

        $err = (string) ($res['error'] ?? 'Gagal menghubungi API Telegram.');

        return redirect()->to(site_url('platform/telegram'))
            ->with('error', 'Gagal mengirim pesan uji coba ke Telegram: ' . $err);
    }

    public function digest()
    {
        $summary = (new TelegramNotifier())->runDailyDigestAndRescue(null, true);
        if (($summary['skipped_reason'] ?? '') !== '') {
            return redirect()->to(site_url('platform/telegram'))
                ->with('error', (string) $summary['skipped_reason']);
        }

        return redirect()->to(site_url('platform/telegram'))
            ->with('success', sprintf(
                'Ringkasan harian & cek pending selesai: %d rescue pending (>30 menit) terkirim, ringkasan harian %s (%d trial <=3 hari, %d order pending).',
                (int) ($summary['rescue_sent'] ?? 0),
                ! empty($summary['digest_sent']) ? 'terkirim' : 'tidak terkirim',
                (int) ($summary['expiring_count'] ?? 0),
                (int) ($summary['pending_orders'] ?? 0)
            ));
    }
}
