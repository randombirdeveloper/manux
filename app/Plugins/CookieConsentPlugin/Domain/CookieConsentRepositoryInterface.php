<?php

declare(strict_types=1);

namespace App\Plugins\CookieConsentPlugin\Domain;

interface CookieConsentRepositoryInterface
{
    public function getSettings(string $tenantId = 'default'): array;

    public function saveSettings(array $settings, string $tenantId = 'default'): void;

    public function logConsent(ConsentRecord $record): ConsentRecord;

    public function findRecentLogs(string $tenantId = 'default', int $limit = 50, int $offset = 0): array;

    public function getConsentStats(string $tenantId = 'default'): array;

    public function purgeLogs(string $tenantId = 'default'): bool;
}
