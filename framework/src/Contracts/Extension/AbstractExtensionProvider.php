<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

abstract class AbstractExtensionProvider implements ExtensionProviderInterface
{
    public function register(RegistrationContext $context): void
    {
    }

    public function boot(RuntimeContext $context): void
    {
    }

    public function detach(RuntimeContext $context): void
    {
    }
}
