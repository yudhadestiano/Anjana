<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Email extends BaseConfig
{
    public string $fromEmail  = 'onboarding@anjana.id';
    public string $fromName   = 'Anjana Sekolah';
    public string $recipients = '';

    /**
     * The "user agent"
     */
    public string $userAgent = 'CodeIgniter';

    /**
     * The mail sending protocol: mail, sendmail, smtp
     */
    public string $protocol = 'smtp';

    /**
     * The server path to Sendmail.
     */
    public string $mailPath = '/usr/sbin/sendmail';

    /**
     * SMTP Server Hostname
     */
    public string $SMTPHost = 'smtp.hostinger.com';

    /**
     * Which SMTP authentication method to use: login, plain
     */
    public string $SMTPAuthMethod = 'login';

    /**
     * SMTP Username
     */
    public string $SMTPUser = 'onboarding@anjana.id';

    /**
     * SMTP Password
     */
    public string $SMTPPass = '';

    /**
     * SMTP Port
     */
    public int $SMTPPort = 465;

    /**
     * SMTP Timeout (in seconds)
     */
    public int $SMTPTimeout = 15;

    /**
     * Enable persistent SMTP connections
     */
    public bool $SMTPKeepAlive = false;

    /**
     * SMTP Encryption.
     *
     * @var string '', 'tls' or 'ssl'. 'tls' will issue a STARTTLS command
     *             to the server. 'ssl' means implicit SSL.
     */
    public string $SMTPCrypto = 'ssl';

    /**
     * Enable word-wrap
     */
    public bool $wordWrap = true;

    /**
     * Character count to wrap at
     */
    public int $wrapChars = 76;

    /**
     * Type of mail, either 'text' or 'html'
     */
    public string $mailType = 'html';

    public string $replyTo = 'onboarding@anjana.id';

    public function __construct()
    {
        parent::__construct();

        $env = static function (string $key, ?string $default = null): ?string {
            if (function_exists('env')) {
                $val = env($key);
                if ($val !== null && $val !== '') {
                    return (string) $val;
                }
            }
            $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
            if ($val !== false && $val !== null && $val !== '') {
                return (string) $val;
            }

            return $default;
        };

        $this->protocol   = strtolower(trim((string) $env('SMTP_PROTOCOL', $this->protocol)));
        $this->SMTPHost   = trim((string) $env('SMTP_HOST', $this->SMTPHost));
        $this->SMTPPort   = (int) $env('SMTP_PORT', (string) $this->SMTPPort);
        $this->SMTPCrypto = strtolower(trim((string) $env('SMTP_CRYPTO', $this->SMTPCrypto)));
        $this->SMTPUser   = trim((string) $env('SMTP_USER', $this->SMTPUser));
        $this->SMTPPass   = (string) $env('SMTP_PASS', $this->SMTPPass);
        $this->replyTo    = trim((string) $env('MAIL_REPLY_TO', $this->replyTo));

        $mailFrom = trim((string) $env('MAIL_FROM', ''));
        if ($mailFrom !== '') {
            if (preg_match('/^(.*)<([^>]+)>$/', $mailFrom, $m) === 1) {
                $name = trim($m[1], " \t\n\r\0\x0B\"'");
                $addr = trim($m[2]);
                if (filter_var($addr, FILTER_VALIDATE_EMAIL) !== false) {
                    $this->fromEmail = $addr;
                }
                if ($name !== '') {
                    $this->fromName = $name;
                }
            } elseif (filter_var($mailFrom, FILTER_VALIDATE_EMAIL) !== false) {
                $this->fromEmail = $mailFrom;
            }
        }
    }

    /**
     * Character set (utf-8, iso-8859-1, etc.)
     */
    public string $charset = 'UTF-8';

    /**
     * Whether to validate the email address
     */
    public bool $validate = false;

    /**
     * Email Priority. 1 = highest. 5 = lowest. 3 = normal
     */
    public int $priority = 3;

    /**
     * Newline character. (Use “\r\n” to comply with RFC 822)
     */
    public string $CRLF = "\r\n";

    /**
     * Newline character. (Use “\r\n” to comply with RFC 822)
     */
    public string $newline = "\r\n";

    /**
     * Enable BCC Batch Mode.
     */
    public bool $BCCBatchMode = false;

    /**
     * Number of emails in each BCC batch
     */
    public int $BCCBatchSize = 200;

    /**
     * Enable notify message from server
     */
    public bool $DSN = false;
}
