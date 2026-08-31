<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\ServiceProvider;
use App\Notifications\Drivers\DisabledMailer;
use App\Notifications\Drivers\LogMailer;
use App\Notifications\Drivers\SmtpMailer;
use App\Notifications\MailerInterface;
use Psr\Log\LoggerInterface;

final class MailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(MailerInterface::class, function (): MailerInterface {
            $config = require __DIR__ . '/../../config/mail.php';
            $driver = $config['driver'] ?? 'disabled';
            $environment = strtolower((string)($_ENV['APP_ENV'] ?? 'production'));

            if ($driver === 'smtp') {
                return new SmtpMailer(
                    is_array($config['smtp'] ?? null) ? $config['smtp'] : [],
                    null,
                    $this->container->get(LoggerInterface::class)
                );
            }
            if ($driver === 'log' && $environment !== 'production') {
                return new LogMailer($this->container->get(\App\Logging\Logger::class));
            }

            return new DisabledMailer();
        });
    }
}
