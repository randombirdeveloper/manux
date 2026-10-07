<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ExtensionStateStoreInterface
{
    public function read(ExtensionScope|string $scope): ExtensionStateSnapshot;

    public function commit(
        ExtensionScope|string $scope,
        int|array $expectedRevision,
        array|int $overrides
    ): bool|ExtensionStateSnapshot;

    public function getActiveExtensionIds(): array;

    public function getRevision(): int;

    public function activate(string $extensionId): int;

    public function deactivate(string $extensionId): int;

    public function isExtensionActive(string $extensionId): bool;
}
