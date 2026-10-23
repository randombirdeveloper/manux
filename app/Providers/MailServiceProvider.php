<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\ServiceProvider;
use App\Mail\Application\Services\MailAutoDiscoverer;
use App\Mail\Application\Services\MailBrandingResolver;
use App\Mail\Application\Services\MailRegistry;
use App\Mail\Application\Services\MailRenderer;
use App\Mail\Application\Services\MailTemplateService;
use App\Mail\Application\Services\TemplatedMailSender;
use App\Mail\Domain\Contracts\MailAssignmentRepositoryInterface;
use App\Mail\Domain\Contracts\MailBrandingProviderInterface;
use App\Mail\Domain\Contracts\MailRendererInterface;
use App\Mail\Domain\Contracts\MailTemplateRepositoryInterface;
use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;
use App\Mail\Infrastructure\Persistence\DatabaseMailAssignmentRepository;
use App\Mail\Infrastructure\Persistence\DatabaseMailTemplateRepository;
use App\Notifications\Drivers\DisabledMailer;
use App\Notifications\Drivers\LogMailer;
use App\Notifications\Drivers\NativeMailer;
use App\Notifications\Drivers\SmtpMailer;
use App\Notifications\MailerInterface;
use App\Enums\MailDriver;
use Psr\Log\LoggerInterface;

final class MailServiceProvider extends ServiceProvider
{
    public function register(?\Framework\Contracts\Extension\RegistrationContext $context = null): void
    {
        if ($context instanceof \App\Core\Container) {
            $this->container = $context;
        }
        $this->container->singleton(MailerInterface::class, function (): MailerInterface {
            $config = (array) \App\Core\Config::get('mail', []);
            $driver = MailDriver::fromConfig((string)($config['driver'] ?? 'disabled'));
            $environment = strtolower((string)($_ENV['APP_ENV'] ?? 'production'));

            if ($driver === MailDriver::Smtp) {
                return new SmtpMailer(
                    is_array($config['smtp'] ?? null) ? $config['smtp'] : [],
                    null,
                    $this->container->has(LoggerInterface::class) ? $this->container->get(LoggerInterface::class) : null
                );
            }
            if ($driver === MailDriver::Native || $driver === MailDriver::Sendmail) {
                return new NativeMailer();
            }
            if ($driver === MailDriver::Log && $environment !== 'production') {
                $logger = $this->container->has(\App\Logging\Logger::class)
                    ? $this->container->get(\App\Logging\Logger::class)
                    : new \App\Logging\Logger();
                return new LogMailer($logger);
            }

            return new DisabledMailer();
        });

        $this->container->singleton(MailBrandingProviderInterface::class, function (): MailBrandingProviderInterface {
            return new MailBrandingResolver();
        });

        $this->container->singleton(MailAutoDiscoverer::class, function (): MailAutoDiscoverer {
            return MailAutoDiscoverer::getInstance($this->container);
        });

        $this->container->singleton(MailRegistry::class, function (): MailRegistry {
            return $this->container->get(MailAutoDiscoverer::class)->discover();
        });

        $this->container->singleton(MailRendererInterface::class, function (): MailRendererInterface {
            return new MailRenderer(
                $this->container->get(MailRegistry::class),
                $this->container->get(MailBrandingProviderInterface::class)
            );
        });

        $this->container->singleton(MailTemplateRepositoryInterface::class, function (): MailTemplateRepositoryInterface {
            return new DatabaseMailTemplateRepository();
        });

        $this->container->singleton(MailAssignmentRepositoryInterface::class, function (): MailAssignmentRepositoryInterface {
            return new DatabaseMailAssignmentRepository();
        });

        $this->container->singleton(MailTemplateService::class, function (): MailTemplateService {
            return new MailTemplateService(
                $this->container->get(MailTemplateRepositoryInterface::class),
                $this->container->get(MailAssignmentRepositoryInterface::class),
                $this->container->get(MailRegistry::class),
                $this->container->get(MailRendererInterface::class)
            );
        });

        $this->container->singleton(TemplatedMailSenderInterface::class, function (): TemplatedMailSenderInterface {
            return new TemplatedMailSender(
                $this->container->get(MailerInterface::class),
                $this->container->get(MailRendererInterface::class),
                $this->container->get(MailRegistry::class),
                $this->container->get(MailTemplateRepositoryInterface::class),
                $this->container->get(MailAssignmentRepositoryInterface::class),
                $this->container->has(LoggerInterface::class) ? $this->container->get(LoggerInterface::class) : null
            );
        });

        $this->container->singleton(TemplatedMailSender::class, function (): TemplatedMailSender {
            return $this->container->get(TemplatedMailSenderInterface::class);
        });
    }
}
