<?php

declare(strict_types=1);

namespace App\Application\Admin\Honeypot;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\SystemSetting;

final class HoneypotService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getAttempts(): array
    {
        $settings = $this->entities->findBy(SystemSetting::class);
        $attempts = [];
        foreach ($settings as $s) {
            if ($s instanceof SystemSetting && str_starts_with((string)$s->key_name, 'honeypot_trap_')) {
                $decoded = json_decode((string)$s->value_text, true);
                if (is_array($decoded)) {
                    $attempts[] = array_merge(['id' => $s->key_name], $decoded);
                }
            }
        }
        return $attempts;
    }

    public function getStats(array $attempts): array
    {
        $total = count($attempts);
        $uniqueIps = count(array_unique(array_map(fn($a) => is_array($a) ? ($a['ip'] ?? $a['ip_address'] ?? '127.0.0.1') : '127.0.0.1', $attempts)));
        $today = count(array_filter($attempts, fn($a) => is_array($a) && str_starts_with((string)($a['detected_at'] ?? ''), date('Y-m-d'))));

        return [
            'total' => $total,
            'unique_ips' => $uniqueIps,
            'today' => $today,
        ];
    }

    public function clear(): int
    {
        return $this->entities->transactional(function (): int {
            $settings = $this->entities->findBy(SystemSetting::class);
            $count = 0;
            foreach ($settings as $s) {
                if ($s instanceof SystemSetting && str_starts_with((string)$s->key_name, 'honeypot_trap_')) {
                    $this->entities->remove($s);
                    $count++;
                }
            }
            $this->entities->flush();
            return $count;
        });
    }
}
