<?php

declare(strict_types=1);

namespace App\Notifications\Drivers;

use App\Notifications\MailerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

final class NativeSocketSmtpMailer implements MailerInterface
{
    private readonly string $host;
    private readonly int $port;
    private readonly string $username;
    private readonly string $password;
    private readonly string $encryption;
    private readonly string $fromAddress;
    private readonly string $fromName;
    private readonly int $timeoutSeconds;
    private readonly LoggerInterface $logger;

    public function __construct(
        array $config = [],
        ?LoggerInterface $logger = null
    ) {
        $this->host = trim((string)($config['host'] ?? ''));
        $this->port = (int)($config['port'] ?? 587);
        $this->username = (string)($config['username'] ?? '');
        $this->password = (string)($config['password'] ?? '');
        $this->encryption = strtolower(trim((string)($config['encryption'] ?? 'tls')));
        $this->fromAddress = trim((string)($config['from_address'] ?? ''));
        $this->fromName = trim((string)($config['from_name'] ?? ''));
        $this->timeoutSeconds = max(2, (int)($config['timeout'] ?? 10));
        $this->logger = $logger ?? new NullLogger();
    }

    public function isEnabled(): bool
    {
        return $this->host !== ''
            && $this->port > 0
            && $this->port <= 65535
            && $this->fromAddress !== ''
            && filter_var($this->fromAddress, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $cleanTo = $this->sanitizeHeader($to);
        if (filter_var($cleanTo, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $cleanSubject = $this->sanitizeHeader($subject);
        $remote = ($this->encryption === 'ssl' ? 'ssl://' : 'tcp://') . $this->host . ':' . $this->port;

        try {
            $errno = 0;
            $errstr = '';
            $socket = @stream_socket_client($remote, $errno, $errstr, $this->timeoutSeconds);
            if (!is_resource($socket)) {
                return false;
            }

            stream_set_timeout($socket, $this->timeoutSeconds);
            try {
                $this->expectCode($socket, [220]);
                $localDomain = (string)(parse_url((string)($_ENV['APP_URL'] ?? 'http://localhost'), PHP_URL_HOST) ?: 'localhost');
                $this->sendCommand($socket, "EHLO {$localDomain}", [250]);

                if ($this->encryption === 'tls') {
                    $this->sendCommand($socket, 'STARTTLS', [220]);
                    if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                        return false;
                    }
                    $this->sendCommand($socket, "EHLO {$localDomain}", [250]);
                }

                if ($this->username !== '') {
                    $this->sendCommand($socket, 'AUTH LOGIN', [334]);
                    $this->sendCommand($socket, base64_encode($this->username), [334]);
                    $this->sendCommand($socket, base64_encode($this->password), [235]);
                }

                $this->sendCommand($socket, "MAIL FROM:<{$this->fromAddress}>", [250]);
                $this->sendCommand($socket, "RCPT TO:<{$cleanTo}>", [250, 251]);
                $this->sendCommand($socket, 'DATA', [354]);

                $mimeMessage = $this->buildMimeMessage($cleanTo, $cleanSubject, $body, $headers);
                fwrite($socket, $mimeMessage . "\r\n.\r\n");
                $this->expectCode($socket, [250]);
                @fwrite($socket, "QUIT\r\n");

                return true;
            } finally {
                fclose($socket);
            }
        } catch (Throwable $e) {
            $this->logger->error(__('errors.mail_delivery_failed'), [
                'exception_type' => $e::class,
            ]);
            return false;
        }
    }

    private function buildMimeMessage(string $to, string $subject, string $body, array $extraHeaders): string
    {
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $fromHeader = $this->fromName !== ''
            ? '=?UTF-8?B?' . base64_encode($this->sanitizeHeader($this->fromName)) . "?= <{$this->fromAddress}>"
            : $this->fromAddress;

        $lines = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $fromHeader,
            'To: <' . $to . '>',
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        foreach ($extraHeaders as $name => $value) {
            if (is_string($name) && is_scalar($value) && preg_match('/^[A-Za-z0-9-]+$/', $name) === 1) {
                $lower = strtolower($name);
                if (!in_array($lower, ['from', 'to', 'subject', 'mime-version', 'content-type', 'content-transfer-encoding'], true)) {
                    $lines[] = $name . ': ' . $this->sanitizeHeader((string)$value);
                }
            }
        }

        $normalizedBody = chunk_split(base64_encode($body), 76, "\r\n");
        return implode("\r\n", $lines) . "\r\n\r\n" . rtrim($normalizedBody, "\r\n");
    }

    private function sendCommand(mixed $socket, string $command, array $expectedCodes): void
    {
        fwrite($socket, $command . "\r\n");
        $this->expectCode($socket, $expectedCodes);
    }

    private function expectCode(mixed $socket, array $expectedCodes): void
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }

        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new \RuntimeException('SMTP unexpected response code: ' . $code);
        }
    }

    private function sanitizeHeader(string $value): string
    {
        return str_replace(["\r", "\n", "\0"], '', trim($value));
    }
}
