<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Database\MemoryPdo;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Application\Resource\ResourceAdapterInterface;
use App\Modules\Experience\Infrastructure\Persistence\Resource\CategoryResourceAdapter;
use App\Modules\Experience\Infrastructure\Persistence\Resource\NavigationResourceAdapter;
use App\Modules\Experience\Infrastructure\Persistence\Resource\SocialLinksResourceAdapter;
use PDO;

class DesignResourcePublisher
{
    private array $adapters;

    public function __construct(
        ?NavigationResourceAdapter $navAdapter = null,
        ?SocialLinksResourceAdapter $socialAdapter = null,
        ?CategoryResourceAdapter $categoryAdapter = null
    ) {
        $this->adapters = [
            'navigation' => $navAdapter ?? new NavigationResourceAdapter(),
            'social_links' => $socialAdapter ?? new SocialLinksResourceAdapter(),
            'category' => $categoryAdapter ?? new CategoryResourceAdapter(),
        ];
    }

    public function getAdapter(string $type): ?ResourceAdapterInterface
    {
        return $this->adapters[$type] ?? null;
    }

    public function validate(array $resourceMutations, string $tenantId, string $theme): void
    {
        $allErrors = [];

        foreach ($this->adapters as $type => $adapter) {
            if (array_key_exists($type, $resourceMutations)) {
                $errors = $adapter->validate($resourceMutations[$type], $tenantId, $theme);
                if (!empty($errors)) {
                    $allErrors[$type] = $errors;
                }
            }
        }

        if (!empty($allErrors)) {
            throw new ValidationException($allErrors);
        }
    }

    public function apply(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $resourceMutations): array
    {
        $this->validate($resourceMutations, $tenantId, $theme);

        $snapshots = [];
        $applied = [];

        foreach ($this->adapters as $type => $adapter) {
            if (array_key_exists($type, $resourceMutations)) {
                $result = $adapter->apply($pdo, $tenantId, $theme, $userId, (array)$resourceMutations[$type]);
                $snapshots[$type] = $result['before'] ?? [];
                $applied[$type] = $result['after'] ?? [];
            }
        }

        return [
            'snapshots' => $snapshots,
            'applied' => $applied,
        ];
    }

    public function rollback(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $snapshots): void
    {
        foreach ($this->adapters as $type => $adapter) {
            if (array_key_exists($type, $snapshots)) {
                $adapter->rollback($pdo, $tenantId, $theme, $userId, (array)$snapshots[$type]);
            }
        }
    }
}
