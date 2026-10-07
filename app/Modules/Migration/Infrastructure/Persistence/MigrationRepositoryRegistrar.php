<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Modules\Migration\Domain\Contract\MigrationArtifactRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationFeatureMatchRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationStepRepositoryInterface;
use Framework\Contracts\Extension\RegistrationContext;

final class MigrationRepositoryRegistrar
{
    public static function register(RegistrationContext $context): void
    {
        $context->singleton(MigrationRunRepositoryInterface::class, function () use ($context) {
            return new DatabaseMigrationRunRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(MigrationStepRepositoryInterface::class, function () use ($context) {
            return new DatabaseMigrationStepRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(MigrationIdMapRepositoryInterface::class, function () use ($context) {
            return new DatabaseMigrationIdMapRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(MigrationIssueRepositoryInterface::class, function () use ($context) {
            return new DatabaseMigrationIssueRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(MigrationFeatureMatchRepositoryInterface::class, function () use ($context) {
            return new DatabaseMigrationFeatureMatchRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(MigrationArtifactRepositoryInterface::class, function () use ($context) {
            return new DatabaseMigrationArtifactRepository($context->get(EntityStoreInterface::class));
        });
    }
}
