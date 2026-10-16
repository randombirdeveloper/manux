<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\View\SlotRegistry;
use Framework\Contracts\Extension\ContributionInstallerInterface;

final class AppSlotInstaller implements ContributionInstallerInterface
{
    public function install(string $extensionId, array $contributions): void
    {
        foreach ($contributions as $slotName => $definition) {
            $entry = is_array($definition) ? $definition : ['handler' => $definition];
            $slot = is_string($slotName) ? $slotName : (string)($entry['slot'] ?? $entry['id'] ?? '');
            $template = $entry['template'] ?? null;
            if ($slot !== '' && is_string($template) && $template !== '') {
                SlotRegistry::registerTemplate(
                    $slot,
                    $template,
                    (int)($entry['priority'] ?? 10),
                    (array)($entry['props'] ?? []),
                    $extensionId
                );
                continue;
            }
            $handler = $entry['handler'] ?? $entry['service'] ?? null;
            if ($slot === '' || (!is_string($handler) && !is_callable($handler))) {
                continue;
            }
            SlotRegistry::register(
                $slot,
                $handler,
                (int)($entry['priority'] ?? 10),
                (array)($entry['props'] ?? []),
                $extensionId
            );
        }
    }

    public function uninstall(string $extensionId): void
    {
        SlotRegistry::unregisterOwner($extensionId);
    }
}
