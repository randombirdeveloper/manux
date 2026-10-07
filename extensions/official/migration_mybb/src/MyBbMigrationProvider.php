<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationMyBb;

use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use Manux\Extension\MigrationMyBb\Adapter\MyBbSourceAdapter;

final class MyBbMigrationProvider implements ExtensionProviderInterface
{
    public function register(RegistrationContext $context): void
    {
        $context->singleton(MyBbSourceAdapter::class, function () {
            return new MyBbSourceAdapter();
        });
    }

    public function boot(RuntimeContext $context): void
    {
    }
}
