<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ExtensionRuntimeInterface extends ExtensionFeatureAvailabilityInterface
{
    public function getRevision(): int;

    public function getManifest(string $id): ?ExtensionManifest;

    public function getActiveExtensionIds(): array;

    public function isExtensionActive(string $extensionId): bool;

    public function hasCapability(string $capability): bool;

    public function getSelectedTheme(): ?string;
}
