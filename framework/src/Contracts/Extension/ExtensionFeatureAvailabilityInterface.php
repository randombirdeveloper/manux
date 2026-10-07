<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ExtensionFeatureAvailabilityInterface
{
    public function isExtensionActive(string $extensionId): bool;

    public function hasCapability(string $capability): bool;

    public function getActiveExtensionIds(): array;

    public function getActiveCapabilities(): array;
}
