<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationXenForo;

use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use Manux\Extension\MigrationXenForo\Adapter\XenForoSourceAdapter;

final class XenForoMigrationProvider implements ExtensionProviderInterface
{
    public function register(RegistrationContext $context): void
    {
        $context->singleton(XenForoSourceAdapter::class, function () {
            return new XenForoSourceAdapter();
        });
    }

    public function boot(RuntimeContext $context): void
    {
    }
}
