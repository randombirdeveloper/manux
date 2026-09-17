<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ExtensionStateStoreInterface
{
    public function getActiveExtensionIds(): array;

    public function getRevision(): int;

    public function activate(string $extensionId): int;

    public function deactivate(string $extensionId): int;

    public function isExtensionActive(string $extensionId): bool;

    public function commit(string $scope, int $expectedRevision, array $activeExtensionIds): bool;
}
