<?php

namespace App\Libraries;

/**
 * Pengirim email transaksional Anjana (SMTP Hostinger SSL 465 utama, fallback Resend REST API).
 */
class ResendMailer
{
    public const API_ENDPOINT = 'https://api.resend.com/emails';

    private string $apiKey;
    private string $defaultFrom;
    private string $defaultReplyTo;
    private string $endpoint;
    private string $smtpHost;
    private int $smtpPort;
    private string $smtpCrypto;
    private string $smtpUser;
    private string $smtpPass;

    /** @var callable|null Transport opsional untuk pengujian otomatis tanpa panggilan jaringan. */
    private $transport;

    public function __construct(
        ?string $apiKey = null,
        ?string $defaultFrom = null,
        ?callable $transport = null,
        string $endpoint = self::API_ENDPOINT
    ) {
        $this->apiKey         = trim((string) ($apiKey ?? self::readEnv('RESEND_API_KEY')));
        $this->defaultFrom    = trim((string) ($defaultFrom ?? self::readEnv('MAIL_FROM')));
        if ($this->defaultFrom === '') {
            $this->defaultFrom = 'Anjana Sekolah <onboarding@anjana.id>';
        }
        $this->defaultReplyTo = trim((string) self::readEnv('MAIL_REPLY_TO'));
        if ($this->defaultReplyTo === '') {
            $this->defaultReplyTo = 'onboarding@anjana.id';
        }

        $emailCfg         = config('Email');
        $this->smtpHost   = trim((string) (self::readEnv('SMTP_HOST') !== '' ? self::readEnv('SMTP_HOST') : ($emailCfg->SMTPHost ?? 'smtp.hostinger.com')));
        $envPort          = self::readEnv('SMTP_PORT');
        $this->smtpPort   = $envPort !== '' ? (int) $envPort : (int) ($emailCfg->SMTPPort ?? 465);
        $this->smtpCrypto = strtolower(trim((string) (self::readEnv('SMTP_CRYPTO') !== '' ? self::readEnv('SMTP_CRYPTO') : ($emailCfg->SMTPCrypto ?? 'ssl'))));
        $this->smtpUser   = trim((string) (self::readEnv('SMTP_USER') !== '' ? self::readEnv('SMTP_USER') : ($emailCfg->SMTPUser ?? 'onboarding@anjana.id')));
        $this->smtpPass   = (string) (self::readEnv('SMTP_PASS') !== '' ? self::readEnv('SMTP_PASS') : ($emailCfg->SMTPPass ?? ''));

        $this->transport = $transport;
        $this->endpoint  = $endpoint;
    }

    public function isSmtpConfigured(): bool
    {
        return $this->smtpHost !== ''
            && $this->smtpUser !== ''
            && trim($this->smtpPass) !== '';
    }

    public function isConfigured(): bool
    {
        return $this->isSmtpConfigured() || $this->apiKey !== '';
    }

    public function getDefaultFrom(): string
    {
        return $this->defaultFrom;
    }

    public function getDefaultReplyTo(): string
    {
        return $this->defaultReplyTo;
    }

    /**
     * Mengirim satu email HTML ke Resend REST API.
     *
     * @param string|array<int, string> $to
     * @param array<string, mixed>      $options Opsional: from, reply_to, text, tags
     *
     * @return array<string, mixed>
     */
    public function send(string|array $to, string $subject, string $html, array $options = []): array
    {
        $recipients = is_array($to) ? $to : [$to];
        $recipients = array_values(array_filter(array_map(
            static fn ($item): string => trim((string) $item),
            $recipients
        )));

        if ($recipients === []) {
            return $this->errorResult(0, 'Alamat email tujuan kosong.');
        }

        foreach ($recipients as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                return $this->errorResult(0, 'Format alamat email tidak valid: ' . $email);
            }
        }

        $from = trim((string) ($options['from'] ?? $this->defaultFrom));
        if ($from === '') {
            return $this->errorResult(0, 'MAIL_FROM belum dikonfigurasi.');
        }

        $replyTo = trim((string) ($options['reply_to'] ?? $this->defaultReplyTo));
        $payload = [
            'from'     => $from,
            'to'       => $recipients,
            'reply_to' => $replyTo,
            'subject'  => $subject,
            'html'     => $html,
        ];

        if (! empty($options['text'])) {
            $payload['text'] = (string) $options['text'];
        }
        if (! empty($options['tags']) && is_array($options['tags'])) {
            $payload['tags'] = $options['tags'];
        }

        // Jalur utama: SMTP (Hostinger SSL port 465) jika kredensial SMTP sudah diisi
        if ($this->transport === null && $this->isSmtpConfigured()) {
            return $this->sendViaSmtp($recipients, $from, $replyTo, $subject, $html, (string) ($payload['text'] ?? ''), $payload);
        }

        if ($this->transport === null && $this->apiKey === '') {
            return [
                'ok'      => false,
                'skipped' => true,
                'status'  => 0,
                'id'      => null,
                'error'   => 'SMTP_PASS (password mailbox ' . $this->smtpUser . ') atau RESEND_API_KEY belum dikonfigurasi di .env.',
                'payload' => $payload,
            ];
        }

        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonBody === false) {
            return $this->errorResult(0, 'Gagal melakukan encode JSON payload email.');
        }

        $headers = [
            'Authorization: Bearer ' . ($this->apiKey !== '' ? $this->apiKey : 'test-key'),
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        if ($this->transport !== null) {
            $response = ($this->transport)($this->endpoint, $headers, $jsonBody, $payload);
            $status   = (int) ($response['status'] ?? 200);
            $rawBody  = (string) ($response['body'] ?? '{}');
            $curlErr  = (string) ($response['error'] ?? '');
        } else {
            [$status, $rawBody, $curlErr] = $this->executeCurl($headers, $jsonBody);
        }

        if ($curlErr !== '') {
            return $this->errorResult($status, 'cURL error: ' . $curlErr, $payload);
        }

        $decoded = json_decode($rawBody, true);
        if ($status >= 200 && $status < 300) {
            return [
                'ok'      => true,
                'skipped' => false,
                'status'  => $status,
                'id'      => is_array($decoded) ? ($decoded['id'] ?? null) : null,
                'error'   => null,
                'payload' => $payload,
            ];
        }

        $apiMessage = is_array($decoded)
            ? (string) ($decoded['message'] ?? $decoded['error'] ?? ('HTTP ' . $status))
            : ('HTTP ' . $status . ': ' . mb_substr($rawBody, 0, 200));

        return $this->errorResult($status, $apiMessage, $payload);
    }

    /**
     * @param array<int, string>   $recipients
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function sendViaSmtp(
        array $recipients,
        string $from,
        string $replyTo,
        string $subject,
        string $html,
        string $altText,
        array $payload
    ): array {
        [$fromEmail, $fromName] = self::parseMailbox($from);
        if ($fromEmail === '' || filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false) {
            $fromEmail = $this->smtpUser;
        }
        if ($fromName === '') {
            $fromName = 'Anjana Sekolah';
        }
        [$replyEmail] = self::parseMailbox($replyTo);
        if ($replyEmail === '' || filter_var($replyEmail, FILTER_VALIDATE_EMAIL) === false) {
            $replyEmail = $fromEmail;
        }

        $emailCfg = config('Email');
        $emailSvc = \Config\Services::email($emailCfg, false);
        $emailSvc->clear(true);
        $emailSvc->initialize([
            'protocol'       => 'smtp',
            'SMTPHost'       => $this->smtpHost,
            'SMTPPort'       => $this->smtpPort,
            'SMTPCrypto'     => $this->smtpCrypto,
            'SMTPUser'       => $this->smtpUser,
            'SMTPPass'       => $this->smtpPass,
            'SMTPAuthMethod' => 'login',
            'SMTPTimeout'    => 15,
            'mailType'       => 'html',
            'charset'        => 'UTF-8',
            'wordWrap'       => true,
            'CRLF'           => "\r\n",
            'newline'        => "\r\n",
        ]);

        $emailSvc->setFrom($fromEmail, $fromName);
        $emailSvc->setReplyTo($replyEmail, $fromName);
        $emailSvc->setTo($recipients);
        $emailSvc->setSubject($subject);
        $emailSvc->setMessage($html);
        if ($altText !== '') {
            $emailSvc->setAltMessage($altText);
        }

        try {
            $sent = $emailSvc->send(false);
            if ($sent) {
                return [
                    'ok'      => true,
                    'skipped' => false,
                    'status'  => 200,
                    'driver'  => 'smtp',
                    'id'      => 'smtp-' . time(),
                    'error'   => null,
                    'payload' => $payload,
                ];
            }

            $debug = trim(strip_tags((string) $emailSvc->printDebugger(['headers'])));
            log_message('error', '[SMTP Mailer] Gagal mengirim email: ' . $debug);

            return $this->errorResult(500, 'SMTP gagal mengirim email: ' . mb_substr($debug, 0, 220), $payload);
        } catch (\Throwable $e) {
            log_message('error', '[SMTP Mailer] Exception: ' . $e->getMessage());

            return $this->errorResult(500, 'SMTP exception: ' . $e->getMessage(), $payload);
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function parseMailbox(string $raw): array
    {
        $raw = trim($raw);
        if (preg_match('/^(.*)<([^>]+)>$/', $raw, $m) === 1) {
            return [trim($m[2]), trim($m[1], " \t\n\r\0\x0B\"'")];
        }

        return [$raw, ''];
    }

    /**
     * @param array<int, string> $headers
     *
     * @return array{0:int, 1:string, 2:string}
     */
    private function executeCurl(array $headers, string $jsonBody): array
    {
        if (! function_exists('curl_init')) {
            return [0, '', 'Ekstensi PHP cURL tidak tersedia.'];
        }

        $ch = curl_init($this->endpoint);
        if ($ch === false) {
            return [0, '', 'Gagal menginisialisasi sesi cURL.'];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
        ]);

        $rawBody = curl_exec($ch);
        $status  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_errno($ch) !== 0 ? (string) curl_error($ch) : '';
        curl_close($ch);

        return [$status, is_string($rawBody) ? $rawBody : '', $curlErr];
    }

    /**
     * @param array<string, mixed>|null $payload
     *
     * @return array<string, mixed>
     */
    private function errorResult(int $status, string $error, ?array $payload = null): array
    {
        return [
            'ok'      => false,
            'skipped' => false,
            'status'  => $status,
            'id'      => null,
            'error'   => $error,
            'payload' => $payload,
        ];
    }

    private static function readEnv(string $key): string
    {
        if (function_exists('env')) {
            $val = env($key);
            if ($val !== null && $val !== '') {
                return (string) $val;
            }
        }

        $fromGetEnv = getenv($key);
        if ($fromGetEnv !== false && $fromGetEnv !== '') {
            return (string) $fromGetEnv;
        }

        return (string) ($_ENV[$key] ?? $_SERVER[$key] ?? '');
    }
}
