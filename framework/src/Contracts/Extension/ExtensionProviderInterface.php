<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ExtensionProviderInterface
{
    public function register(RegistrationContext $context): void;

    public function boot(RuntimeContext $context): void;
}
