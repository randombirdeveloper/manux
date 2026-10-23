<?php

declare(strict_types=1);

namespace App\Notifications\Drivers;

use App\Notifications\MailerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

final class SmtpMailer implements MailerInterface
{
    private readonly string $host;
    private readonly int $port;
    private readonly string $username;
    private readonly string $password;
    private readonly string $encryption;
    private readonly string $fromAddress;
    private readonly string $fromName;
    private readonly LoggerInterface $logger;

    public function __construct(
        array $config = [],
        private ?TransportInterface $transport = null,
        ?LoggerInterface $logger = null
    ) {
        $this->host = trim((string)($config['host'] ?? ''));
        $this->port = (int)($config['port'] ?? 0);
        $this->username = (string)($config['username'] ?? '');
        $this->password = (string)($config['password'] ?? '');
        $this->encryption = strtolower(trim((string)($config['encryption'] ?? '')));
        $this->fromAddress = trim((string)($config['from_address'] ?? ''));
        $this->fromName = trim((string)($config['from_name'] ?? ''));
        $this->logger = $logger ?? new NullLogger();
    }

    public function isEnabled(): bool
    {
        return $this->transport !== null || (
            $this->host !== ''
            && $this->port > 0
            && $this->port <= 65535
            && $this->fromAddress !== ''
        );
    }

    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        if ($this->transport === null && (!class_exists(Email::class) || !class_exists(Transport::class))) {
            $socketMailer = new NativeSocketSmtpMailer([
                'host' => $this->host,
                'port' => $this->port,
                'username' => $this->username,
                'password' => $this->password,
                'encryption' => $this->encryption,
                'from_address' => $this->fromAddress,
                'from_name' => $this->fromName,
            ], $this->logger);
            return $socketMailer->send($to, $subject, $body, $headers);
        }

        try {
            $email = (new Email())
                ->from(new Address($this->fromAddress, $this->fromName))
                ->to(new Address($this->validatedHeaderValue($to)))
                ->subject($this->validatedHeaderValue($subject))
                ->html($body);

            $this->applyHeaders($email, $headers);
            $this->transport()->send($email);

            return true;
        } catch (Throwable $exception) {
            $this->logger->error(__('errors.mail_delivery_failed'), [
                'exception_type' => $exception::class,
            ]);

            return false;
        }
    }

    private function transport(): TransportInterface
    {
        if ($this->transport === null) {
            $this->transport = Transport::fromDsn($this->dsn(), logger: $this->logger);
        }

        return $this->transport;
    }

    private function dsn(): string
    {
        if (preg_match('/^[a-z0-9.\-:\[\]]+$/i', $this->host) !== 1) {
            throw new \InvalidArgumentException(__('errors.mail_configuration_invalid'));
        }

        $scheme = $this->encryption === 'ssl' ? 'smtps' : 'smtp';
        $credentials = '';
        if ($this->username !== '') {
            $credentials = rawurlencode($this->username) . ':' . rawurlencode($this->password) . '@';
        }
        $query = $this->encryption === 'tls' ? '?require_tls=true' : '';

        return $scheme . '://' . $credentials . $this->host . ':' . $this->port . $query;
    }

    private function applyHeaders(Email $email, array $headers): void
    {
        foreach ($headers as $name => $value) {
            if (!is_string($name) || !is_scalar($value)) {
                throw new \InvalidArgumentException(__('errors.mail_header_invalid'));
            }

            $normalizedName = strtolower($name);
            if (in_array($normalizedName, ['from', 'to', 'subject', 'content-type', 'mime-version'], true)) {
                throw new \InvalidArgumentException(__('errors.mail_header_invalid'));
            }
            if (preg_match('/^[A-Za-z0-9-]+$/', $name) !== 1) {
                throw new \InvalidArgumentException(__('errors.mail_header_invalid'));
            }

            $email->getHeaders()->addTextHeader($name, $this->validatedHeaderValue((string)$value));
        }
    }

    private function validatedHeaderValue(string $value): string
    {
        if (str_contains($value, "\r") || str_contains($value, "\n")) {
            throw new \InvalidArgumentException(__('errors.mail_header_invalid'));
        }

        return $value;
    }
}
