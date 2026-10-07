<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationVBulletin56;

use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use Manux\Extension\MigrationVBulletin56\Adapter\VBulletin56SourceAdapter;

final class VBulletin56MigrationProvider implements ExtensionProviderInterface
{
    public function register(RegistrationContext $context): void
    {
        $context->singleton(VBulletin56SourceAdapter::class, function () {
            return new VBulletin56SourceAdapter();
        });
    }

    public function boot(RuntimeContext $context): void
    {
    }
}
