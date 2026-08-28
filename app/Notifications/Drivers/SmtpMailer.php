<?php

declare(strict_types=1);

namespace App\Notifications\Drivers;

use App\Notifications\MailerInterface;

class SmtpMailer implements MailerInterface
{
    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private string $encryption;
    private string $fromEmail;
    private string $fromName;

    public function __construct(
        ?string $host = null,
        ?int $port = null,
        ?string $username = null,
        ?string $password = null,
        ?string $encryption = null,
        ?string $fromEmail = null,
        ?string $fromName = null
    ) {
        $this->host = $host ?? (string)($_ENV['MAIL_HOST'] ?? '127.0.0.1');
        $this->port = $port ?? (int)($_ENV['MAIL_PORT'] ?? 2525);
        $this->username = $username ?? (string)($_ENV['MAIL_USERNAME'] ?? '');
        $this->password = $password ?? (string)($_ENV['MAIL_PASSWORD'] ?? '');
        $this->encryption = $encryption ?? (string)($_ENV['MAIL_ENCRYPTION'] ?? 'tls');
        $this->fromEmail = $fromEmail ?? (string)($_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@forum.local');
        $this->fromName = $fromName ?? (string)($_ENV['MAIL_FROM_NAME'] ?? 'Manux Forum');
    }

    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        $defaultHeaders = [
            'From' => "{$this->fromName} <{$this->fromEmail}>",
            'Reply-To' => $this->fromEmail,
            'X-Mailer' => 'Manux Enterprise Mailer',
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8',
        ];

        $mergedHeaders = array_merge($defaultHeaders, $headers);

        $socketHost = ($this->encryption === 'ssl' ? 'ssl://' : '') . $this->host;
        $socket = @fsockopen($socketHost, $this->port, $errno, $errstr, 5);

        if (!$socket) {
            return false;
        }

        $read = fgets($socket, 512);

        fputs($socket, "EHLO " . gethostname() . "\r\n");
        $read = fgets($socket, 512);

        if ($this->encryption === 'tls') {
            fputs($socket, "STARTTLS\r\n");
            $read = fgets($socket, 512);
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            fputs($socket, "EHLO " . gethostname() . "\r\n");
            $read = fgets($socket, 512);
        }

        if ($this->username !== '' && $this->password !== '') {
            fputs($socket, "AUTH LOGIN\r\n");
            $read = fgets($socket, 512);
            fputs($socket, base64_encode($this->username) . "\r\n");
            $read = fgets($socket, 512);
            fputs($socket, base64_encode($this->password) . "\r\n");
            $read = fgets($socket, 512);
        }

        fputs($socket, "MAIL FROM: <{$this->fromEmail}>\r\n");
        $read = fgets($socket, 512);

        fputs($socket, "RCPT TO: <{$to}>\r\n");
        $read = fgets($socket, 512);

        fputs($socket, "DATA\r\n");
        $read = fgets($socket, 512);

        $headerStr = '';
        foreach ($mergedHeaders as $k => $v) {
            $headerStr .= "{$k}: {$v}\r\n";
        }
        $headerStr .= "To: {$to}\r\n";
        $headerStr .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";

        fputs($socket, $headerStr . "\r\n" . $body . "\r\n.\r\n");
        $read = fgets($socket, 512);

        fputs($socket, "QUIT\r\n");
        fclose($socket);

        return true;
    }
}
