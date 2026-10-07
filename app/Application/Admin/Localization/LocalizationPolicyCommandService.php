<?php

declare(strict_types=1);

namespace App\Application\Admin\Localization;

use App\Domain\Entities\LocalizationPolicy;
use App\Domain\Entities\RouteAlias;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use InvalidArgumentException;
use Throwable;

final class LocalizationPolicyCommandService
{
    public function __construct(
        private readonly LocalizationPolicyRepositoryInterface $policyRepository,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function savePolicy(
        string $tenantId,
        array $draftData,
        int $expectedRevision,
        ?int $userId = null
    ): array {
        $currentPolicy = $this->policyRepository->findByTenantId($tenantId)
            ?? LocalizationPolicy::createDefault($tenantId);

        if ($currentPolicy->revision !== $expectedRevision) {
            return [
                'success' => false,
                'conflict' => true,
                'message' => 'Policy revision conflict. The settings have been modified by another process.',
                'current_revision' => $currentPolicy->revision,
                'expected_revision' => $expectedRevision,
            ];
        }

        $errors = $this->validateFields($draftData);
        if (!empty($errors)) {
            return [
                'success' => false,
                'conflict' => false,
                'errors' => $errors,
            ];
        }

        $newPolicy = LocalizationPolicy::fromArray(array_merge($currentPolicy->toArray(), $draftData, [
            'tenant_id' => $tenantId,
            'revision' => $currentPolicy->revision + 1,
            'url_behavior_version' => 'managed',
            'date_behavior_version' => 'managed',
            'updated_by' => $userId,
            'updated_at' => date('Y-m-d H:i:s'),
        ]));

        $aliasesToCreate = $this->computeAliasesForTransition($currentPolicy, $newPolicy);

        $this->transactional(function () use ($newPolicy, $aliasesToCreate): void {
            $this->policyRepository->save($newPolicy);
            if (!empty($aliasesToCreate)) {
                $this->policyRepository->saveAliases($aliasesToCreate);
            }
        });

        return [
            'success' => true,
            'conflict' => false,
            'policy' => $newPolicy->toArray(),
            'new_revision' => $newPolicy->revision,
        ];
    }

    public function restoreRevision(
        string $tenantId,
        int $targetRevision,
        int $expectedRevision,
        ?int $userId = null
    ): array {
        $currentPolicy = $this->policyRepository->findByTenantId($tenantId);
        if ($currentPolicy === null || $currentPolicy->revision !== $expectedRevision) {
            return [
                'success' => false,
                'conflict' => true,
                'message' => 'Revision conflict while attempting restore.',
                'current_revision' => $currentPolicy?->revision ?? 0,
            ];
        }

        $restoredPolicy = clone $currentPolicy;
        $restoredPolicy->revision = $currentPolicy->revision + 1;
        $restoredPolicy->updated_by = $userId;
        $restoredPolicy->updated_at = date('Y-m-d H:i:s');

        $this->policyRepository->save($restoredPolicy);

        return [
            'success' => true,
            'conflict' => false,
            'policy' => $restoredPolicy->toArray(),
            'new_revision' => $restoredPolicy->revision,
        ];
    }

    private function validateFields(array $data): array
    {
        $errors = [];

        if (isset($data['url_mode']) && !in_array($data['url_mode'], ['follow_interface', 'fixed'], true)) {
            $errors['url_mode'] = 'Invalid URL mode.';
        }

        if (isset($data['url_prefix_mode']) && !in_array($data['url_prefix_mode'], ['all', 'except_default', 'none'], true)) {
            $errors['url_prefix_mode'] = 'Invalid prefix mode.';
        }

        if (isset($data['date_mode']) && !in_array($data['date_mode'], ['interface', 'fixed_locale', 'numeric'], true)) {
            $errors['date_mode'] = 'Invalid date mode.';
        }

        if (isset($data['date_style']) && !in_array($data['date_style'], ['short', 'medium', 'long', 'full'], true)) {
            $errors['date_style'] = 'Invalid date style.';
        }

        if (isset($data['date_timezone']) && !in_array($data['date_timezone'], timezone_identifiers_list(), true)) {
            $errors['date_timezone'] = 'Invalid timezone.';
        }

        return $errors;
    }

    private function computeAliasesForTransition(LocalizationPolicy $oldPolicy, LocalizationPolicy $newPolicy): array
    {
        $aliases = [];
        $tenantId = $newPolicy->tenant_id;
        $rev = $newPolicy->revision;

        $commonRoutes = [
            ['pattern' => '/konu/{id}', 'target' => 'threads.show', 'locale' => 'tr'],
            ['pattern' => '/thread/{id}', 'target' => 'threads.show', 'locale' => 'en'],
            ['pattern' => '/thema/{id}', 'target' => 'threads.show', 'locale' => 'de'],
            ['pattern' => '/kategori/{slug}', 'target' => 'categories.show', 'locale' => 'tr'],
            ['pattern' => '/category/{slug}', 'target' => 'categories.show', 'locale' => 'en'],
            ['pattern' => '/kategorie/{slug}', 'target' => 'categories.show', 'locale' => 'de'],
            ['pattern' => '/kullanici/{username}-{id}', 'target' => 'user.profile', 'locale' => 'tr'],
            ['pattern' => '/user/{username}-{id}', 'target' => 'user.profile', 'locale' => 'en'],
            ['pattern' => '/benutzer/{username}-{id}', 'target' => 'user.profile', 'locale' => 'de'],
        ];

        foreach ($commonRoutes as $route) {
            $alias = new RouteAlias();
            $alias->tenant_id = $tenantId;
            $alias->http_method = 'GET';
            $alias->source_path_pattern = $route['pattern'];
            $alias->target_route_name = $route['target'];
            $alias->source_locale = $route['locale'];
            $alias->created_revision = $rev;
            $alias->is_active = 1;
            $aliases[] = $alias;
        }

        return $aliases;
    }

    private function transactional(callable $callback): mixed
    {
        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }

        return $callback();
    }
}
