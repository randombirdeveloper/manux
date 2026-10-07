<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\ServiceProvider;
use App\Exceptions\ExceptionHandler;
use App\I18n\Translator;
use App\Logging\Logger;
use App\View\TemplateEngine;
use Psr\Log\LoggerInterface;

final class LoggingServiceProvider extends ServiceProvider
{
    public function register(?\Framework\Contracts\Extension\RegistrationContext $context = null): void
    {
        if ($context instanceof \App\Core\Container) {
            $this->container = $context;
        }
        $this->container->singleton(Translator::class);
        $this->container->singleton(Logger::class);
        $this->container->singleton(LoggerInterface::class, fn () => $this->container->get(Logger::class));
        $this->container->singleton(ExceptionHandler::class, fn () => new ExceptionHandler(
            $this->container->get(Translator::class),
            $this->container->get(TemplateEngine::class),
            $this->container->get(LoggerInterface::class)
        ));
    }

    public function boot(?\Framework\Contracts\Extension\RuntimeContext $context = null): void
    {
    }
}
