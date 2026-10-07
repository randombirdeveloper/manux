<?php

declare(strict_types=1);

namespace App\Application\Admin\Honeypot;

use App\Domain\Entities\SystemSetting;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class HoneypotService
{
    public function __construct(
        private readonly SettingsRepositoryInterface $settings,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function getAttempts(): array
    {
        $settings = $this->settings->findAll();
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
        $uniqueIps = count(array_unique(array_map(fn ($a) => is_array($a) ? ($a['ip'] ?? $a['ip_address'] ?? '127.0.0.1') : '127.0.0.1', $attempts)));
        $today = count(array_filter($attempts, fn ($a) => is_array($a) && str_starts_with((string)($a['detected_at'] ?? ''), date('Y-m-d'))));

        return [
            'total' => $total,
            'unique_ips' => $uniqueIps,
            'today' => $today,
        ];
    }

    public function clear(): int
    {
        return $this->transactional(function (): int {
            $settings = $this->settings->findAll();
            $count = 0;
            foreach ($settings as $s) {
                if ($s instanceof SystemSetting && str_starts_with((string)$s->key_name, 'honeypot_trap_')) {
                    $this->settings->delete($s);
                    $count++;
                }
            }
            return $count;
        });
    }

    private function transactional(callable $callback): mixed
    {
        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }

        return $callback();
    }
}
