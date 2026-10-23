<?php

declare(strict_types=1);

namespace App\Plugins\CookieConsentPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\CookieConsentPlugin\Domain\ConsentRecord;
use App\Plugins\CookieConsentPlugin\Domain\CookieConsentRepositoryInterface;
use PDO;

final class PdoCookieConsentRepository implements CookieConsentRepositoryInterface
{
    private Connection|PDO|MemoryPdo $connection;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->connection = $pdo;
        } elseif ($connection !== null) {
            $this->connection = $connection;
        } else {
            $this->connection = new Connection();
        }
    }

    public function getSettings(string $tenantId = 'default'): array
    {
        try {
            $rows = (new QueryBuilder($this->connection))
                ->table('cookie_consent_settings')
                ->where('tenant_id', $tenantId)
                ->get();

            $settings = [];
            foreach ($rows as $row) {
                $key = (string)($row['setting_key'] ?? '');
                if ($key !== '') {
                    $settings[$key] = (string)($row['setting_value'] ?? '');
                }
            }

            return $settings;
        } catch (\Throwable) {
            return [];
        }
    }

    public function saveSettings(array $settings, string $tenantId = 'default'): void
    {
        $now = date('Y-m-d H:i:s');
        try {
            foreach ($settings as $key => $value) {
                $settingKey = trim((string)$key);
                if ($settingKey === '') {
                    continue;
                }
                $settingValue = is_bool($value) ? ($value ? '1' : '0') : (string)$value;

                $existing = (new QueryBuilder($this->connection))
                    ->table('cookie_consent_settings')
                    ->where('tenant_id', $tenantId)
                    ->where('setting_key', $settingKey)
                    ->first();

                if ($existing !== null) {
                    (new QueryBuilder($this->connection))
                        ->table('cookie_consent_settings')
                        ->where('tenant_id', $tenantId)
                        ->where('setting_key', $settingKey)
                        ->update([
                            'setting_value' => $settingValue,
                            'updated_at' => $now,
                        ]);
                } else {
                    (new QueryBuilder($this->connection))
                        ->table('cookie_consent_settings')
                        ->insert([
                            'tenant_id' => $tenantId,
                            'setting_key' => $settingKey,
                            'setting_value' => $settingValue,
                            'updated_at' => $now,
                        ]);
                }
            }
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function logConsent(ConsentRecord $record): ConsentRecord
    {
        $now = $record->createdAt ?? date('Y-m-d H:i:s');
        try {
            $id = (new QueryBuilder($this->connection))
                ->table('cookie_consent_logs')
                ->insertGetId([
                    'tenant_id' => $record->tenantId,
                    'consent_token' => $record->consentToken,
                    'user_id' => $record->userId,
                    'ip_hash' => $record->ipHash,
                    'user_agent' => mb_substr($record->userAgent, 0, 250, 'UTF-8'),
                    'policy_version' => $record->policyVersion,
                    'necessary' => 1,
                    'functional' => $record->functional ? 1 : 0,
                    'analytics' => $record->analytics ? 1 : 0,
                    'marketing' => $record->marketing ? 1 : 0,
                    'decision_mode' => $record->decisionMode,
                    'created_at' => $now,
                ]);
            $record->id = (int)$id;
            $record->createdAt = $now;
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }

        return $record;
    }

    public function findRecentLogs(string $tenantId = 'default', int $limit = 50, int $offset = 0): array
    {
        try {
            $rows = (new QueryBuilder($this->connection))
                ->table('cookie_consent_logs')
                ->where('tenant_id', $tenantId)
                ->orderBy('id', 'DESC')
                ->limit(max(1, $limit))
                ->offset(max(0, $offset))
                ->get();

            return array_map([$this, 'hydrateRecord'], $rows);
        } catch (\Throwable) {
            return [];
        }
    }

    public function getConsentStats(string $tenantId = 'default'): array
    {
        $default = [
            'total' => 0,
            'accept_all' => 0,
            'reject_optional' => 0,
            'custom' => 0,
            'functional_enabled' => 0,
            'analytics_enabled' => 0,
            'marketing_enabled' => 0,
        ];

        try {
            $rows = (new QueryBuilder($this->connection))
                ->table('cookie_consent_logs')
                ->where('tenant_id', $tenantId)
                ->get();

            $stats = $default;
            $stats['total'] = count($rows);

            foreach ($rows as $row) {
                $mode = (string)($row['decision_mode'] ?? 'custom');
                if ($mode === 'accept_all') {
                    $stats['accept_all']++;
                } elseif ($mode === 'reject_optional') {
                    $stats['reject_optional']++;
                } else {
                    $stats['custom']++;
                }

                if ((int)($row['functional'] ?? 0) === 1) {
                    $stats['functional_enabled']++;
                }
                if ((int)($row['analytics'] ?? 0) === 1) {
                    $stats['analytics_enabled']++;
                }
                if ((int)($row['marketing'] ?? 0) === 1) {
                    $stats['marketing_enabled']++;
                }
            }

            return $stats;
        } catch (\Throwable) {
            return $default;
        }
    }

    public function purgeLogs(string $tenantId = 'default'): bool
    {
        try {
            (new QueryBuilder($this->connection))
                ->table('cookie_consent_logs')
                ->where('tenant_id', $tenantId)
                ->delete();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function hydrateRecord(array $row): ConsentRecord
    {
        return new ConsentRecord(
            tenantId: (string)($row['tenant_id'] ?? 'default'),
            consentToken: (string)($row['consent_token'] ?? ''),
            userId: isset($row['user_id']) && $row['user_id'] !== null ? (int)$row['user_id'] : null,
            ipHash: (string)($row['ip_hash'] ?? ''),
            userAgent: (string)($row['user_agent'] ?? ''),
            policyVersion: (string)($row['policy_version'] ?? '1.0'),
            necessary: (int)($row['necessary'] ?? 1) === 1,
            functional: (int)($row['functional'] ?? 0) === 1,
            analytics: (int)($row['analytics'] ?? 0) === 1,
            marketing: (int)($row['marketing'] ?? 0) === 1,
            decisionMode: (string)($row['decision_mode'] ?? 'custom'),
            id: isset($row['id']) ? (int)$row['id'] : null,
            createdAt: isset($row['created_at']) ? (string)$row['created_at'] : null,
        );
    }
}
