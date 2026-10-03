<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Domain;

interface ShieldRepositoryInterface
{
    public function findActiveRules(string $tenantId = 'default'): array;

    public function findAllRules(string $tenantId = 'default', int $limit = 200, int $offset = 0): array;

    public function findRuleById(int $id, string $tenantId = 'default'): ?ShieldRule;

    public function saveRule(ShieldRule $rule): ShieldRule;

    public function deleteRule(int $id, string $tenantId = 'default'): bool;

    public function countRules(string $tenantId = 'default'): int;

    public function findCategories(string $tenantId = 'default'): array;

    public function findCategoryById(int $id, string $tenantId = 'default'): ?ShieldCategory;

    public function saveCategory(ShieldCategory $category): ShieldCategory;

    public function deleteCategory(int $id, string $tenantId = 'default'): bool;

    public function findWhitelist(string $tenantId = 'default'): array;

    public function saveWhitelistEntry(ShieldWhitelistEntry $entry): ShieldWhitelistEntry;

    public function deleteWhitelistEntry(int $id, string $tenantId = 'default'): bool;

    public function isWordWhitelisted(string $word, string $tenantId = 'default'): bool;

    public function saveIncident(ShieldIncident $incident): ShieldIncident;

    public function findIncidents(string $tenantId = 'default', int $limit = 50, int $offset = 0): array;

    public function countIncidents(string $tenantId = 'default'): int;

    public function updateIncidentStatus(int $id, string $status, string $tenantId = 'default'): bool;

    public function getIncidentStats(string $tenantId = 'default'): array;
}
