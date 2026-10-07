<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ExtensionStateRepositoryInterface
{
    public function read(ExtensionScope|string $scope): ExtensionStateSnapshot;

    public function commit(
        ExtensionScope|string $scope,
        int|array $expectedRevision,
        array|int $overrides
    ): bool|ExtensionStateSnapshot;
}
