<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface RuntimeSnapshotRepositoryInterface
{
    public function get(ExtensionScope $scope): ?CompiledRuntimeSnapshot;

    public function save(CompiledRuntimeSnapshot $snapshot, ?int $expectedRevision = null): bool;

    public function invalidate(ExtensionScope $scope): bool;

    public function invalidateAll(): bool;
}
