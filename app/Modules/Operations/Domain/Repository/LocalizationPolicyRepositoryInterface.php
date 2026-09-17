<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain\Repository;

use App\Core\Routing\Contracts\RouteLocalizationPolicyProviderInterface;
use App\Domain\Entities\LocalizationPolicy;
use App\Domain\Entities\RouteAlias;

interface LocalizationPolicyRepositoryInterface extends RouteLocalizationPolicyProviderInterface
{
    public function findByTenantId(string $tenantId): ?LocalizationPolicy;

    public function save(LocalizationPolicy $policy): void;

    public function findAliases(string $tenantId, bool $activeOnly = true): array;

    public function saveAliases(array $aliases): void;

    public function saveAlias(RouteAlias $alias): void;

    public function deactivateAliases(string $tenantId, array $patterns = []): void;
}
