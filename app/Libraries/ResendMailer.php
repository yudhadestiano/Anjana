<?php

namespace App\Libraries;

/**
 * Pengirim email transaksional melalui Resend REST API (cURL).
 */
class ResendMailer
{
    public const API_ENDPOINT = 'https://api.resend.com/emails';

    private string $apiKey;
    private string $defaultFrom;
    private string $endpoint;

    /** @var callable|null Transport opsional untuk pengujian otomatis tanpa panggilan jaringan. */
    private $transport;

    public function __construct(
        ?string $apiKey = null,
        ?string $defaultFrom = null,
        ?callable $transport = null,
        string $endpoint = self::API_ENDPOINT
    ) {
        $this->apiKey      = trim((string) ($apiKey ?? self::readEnv('RESEND_API_KEY')));
        $this->defaultFrom = trim((string) ($defaultFrom ?? self::readEnv('MAIL_FROM')));
        if ($this->defaultFrom === '') {
            $this->defaultFrom = 'Anjana Sekolah <onboarding@anjana.sch.id>';
        }
        $this->transport = $transport;
        $this->endpoint  = $endpoint;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    public function getDefaultFrom(): string
    {
        return $this->defaultFrom;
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

        $payload = [
            'from'    => $from,
            'to'      => $recipients,
            'subject' => $subject,
            'html'    => $html,
        ];

        if (! empty($options['text'])) {
            $payload['text'] = (string) $options['text'];
        }
        if (! empty($options['reply_to'])) {
            $payload['reply_to'] = (string) $options['reply_to'];
        }
        if (! empty($options['tags']) && is_array($options['tags'])) {
            $payload['tags'] = $options['tags'];
        }

        if ($this->transport === null && $this->apiKey === '') {
            return [
                'ok'      => false,
                'skipped' => true,
                'status'  => 0,
                'id'      => null,
                'error'   => 'RESEND_API_KEY belum dikonfigurasi.',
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
