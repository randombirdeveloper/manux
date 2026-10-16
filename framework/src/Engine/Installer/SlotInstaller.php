<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class SlotInstaller implements ContributionInstallerInterface
{
    private array $installedSlots = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedSlots[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedSlots[$extensionId]);
    }

    public function getInstalledSlots(): array
    {
        return $this->installedSlots;
    }

    public function getContributionsForSlot(string $slotId): array
    {
        $entries = [];
        foreach ($this->installedSlots as $extensionId => $slots) {
            foreach ($slots as $key => $def) {
                $targetSlot = is_string($key) ? $key : (is_array($def) ? (string)($def['slot'] ?? ($def['id'] ?? '')) : '');
                if ($targetSlot !== $slotId) {
                    continue;
                }
                $normalized = is_array($def) ? $def : ['content' => (string)$def];
                $normalized['extension_id'] = $extensionId;
                $normalized['slot'] = $targetSlot;
                $normalized['priority'] = (int)($normalized['priority'] ?? 10);
                $entries[] = $normalized;
            }
        }

        usort($entries, static function (array $a, array $b): int {
            $cmp = ((int)$a['priority']) <=> ((int)$b['priority']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp((string)$a['extension_id'], (string)$b['extension_id']);
        });

        return $entries;
    }
}
