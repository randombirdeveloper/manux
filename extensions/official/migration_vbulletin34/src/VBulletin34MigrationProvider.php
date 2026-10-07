<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationVBulletin34;

use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use Manux\Extension\MigrationVBulletin34\Adapter\VBulletin34SourceAdapter;

final class VBulletin34MigrationProvider implements ExtensionProviderInterface
{
    public function register(RegistrationContext $context): void
    {
        $context->singleton(VBulletin34SourceAdapter::class, function () {
            return new VBulletin34SourceAdapter();
        });
    }

    public function boot(RuntimeContext $context): void
    {
    }
}
