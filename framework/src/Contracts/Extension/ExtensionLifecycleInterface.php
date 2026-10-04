<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ExtensionLifecycleInterface
{
    public function onInstall(RuntimeContext $context): void;

    public function onUpgrade(RuntimeContext $context, string $fromVersion): void;

    public function onEnable(RuntimeContext $context): void;

    public function onDisable(RuntimeContext $context): void;

    public function onUninstall(RuntimeContext $context, bool $purgeData = false): void;
}
