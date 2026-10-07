<?php

declare(strict_types=1);

namespace App\Core;

use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

abstract class ServiceProvider implements ExtensionProviderInterface
{
    protected ?Container $container = null;

    public function __construct(?Container $container = null)
    {
        $this->container = $container;
    }

    public function register(?RegistrationContext $context = null): void
    {
        if ($this->container === null && $context instanceof Container) {
            $this->container = $context;
        }
    }

    public function boot(?RuntimeContext $context = null): void
    {
        if ($this->container === null && $context instanceof Container) {
            $this->container = $context;
        }
    }
}
