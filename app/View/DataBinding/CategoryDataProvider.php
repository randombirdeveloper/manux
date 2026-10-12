<?php

declare(strict_types=1);

namespace App\View\DataBinding;

use App\Application\Contracts\CategoryCountQueryInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Http\Helpers\WebAuthHelper;
use App\Logging\Logger;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use Throwable;

class CategoryDataProvider implements DataProviderInterface
{
    private ?CategoryRepositoryInterface $categories;
    private ?PrincipalAuthorizationInterface $authorization;
    private ?CategoryCountQueryInterface $categoryCounts;

    public function __construct(
        ?CategoryRepositoryInterface $categories = null,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?CategoryCountQueryInterface $categoryCounts = null,
        private readonly ?Logger $logger = null
    ) {
        $this->categories = $categories;
        $this->authorization = $authorization;
        $this->categoryCounts = $categoryCounts;
    }

    private function resolveRepository(): ?CategoryRepositoryInterface
    {
        if ($this->categories === null && function_exists('app') && app()->has(CategoryRepositoryInterface::class)) {
            $this->categories = app(CategoryRepositoryInterface::class);
        }
        return $this->categories;
    }

    private function resolveAuthorization(): ?PrincipalAuthorizationInterface
    {
        if ($this->authorization === null && function_exists('app') && app()->has(PrincipalAuthorizationInterface::class)) {
            $this->authorization = app(PrincipalAuthorizationInterface::class);
        }
        return $this->authorization;
    }

    private function resolveCategoryCounts(): ?CategoryCountQueryInterface
    {
        if ($this->categoryCounts === null && function_exists('app') && app()->has(CategoryCountQueryInterface::class)) {
            $this->categoryCounts = app(CategoryCountQueryInterface::class);
        }
        return $this->categoryCounts;
    }

    public function getName(): string
    {
        return 'categories';
    }

    public function getData(array $params = []): array
    {
        $currentUserId = function_exists('current_user_id') ? (current_user_id() ?? 0) : (WebAuthHelper::getUserId() ?? 0);
        $auth = $this->resolveAuthorization();
        $canManage = $auth !== null && $currentUserId > 0 && $auth->allows($currentUserId, \App\Domain\Enums\SystemCapability::CATEGORY_MANAGE);

        $criteria = [];
        $tenantId = $params['tenant_id'] ?? ($_SESSION['tenant_id'] ?? null);
        if ($tenantId !== null && $tenantId !== '' && $tenantId !== 'all') {
            $criteria['tenant_id'] = is_numeric($tenantId) ? (int)$tenantId : $tenantId;
        }
        if (isset($params['is_active'])) {
            $criteria['is_active'] = (int)$params['is_active'];
        } elseif (!$canManage) {
            $criteria['is_active'] = 1;
        }

        if (isset($params['parent_id'])) {
            $criteria['parent_id'] = $params['parent_id'] === 0 ? null : (int)$params['parent_id'];
        } elseif (($params['scope'] ?? '') === 'root') {
            $criteria['parent_id'] = null;
        }

        $cacheKey = 'category_data_' . md5(serialize($params) . '_' . ($canManage ? '1' : '0'));
        $cache = function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)
            ? app(\App\Cache\HybridCacheManager::class)
            : (function_exists('app') && app()->has(\Psr\SimpleCache\CacheInterface::class) ? app(\Psr\SimpleCache\CacheInterface::class) : null);

        if ($cache !== null) {
            $cached = $cache->get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $isShowcase = !empty($params['showcase']) || ($params['scope'] ?? '') === 'showcase';
        if ($isShowcase) {
            $criteria['show_on_homepage'] = 1;
            $orderBy = ['homepage_order' => 'ASC'];
            $limit = isset($params['limit']) && (int)$params['limit'] > 0 ? (int)$params['limit'] : 10;
        } else {
            $orderBy = ['name' => 'ASC'];
            $limit = isset($params['limit']) && (int)$params['limit'] > 0 ? (int)$params['limit'] : null;
        }

        try {
            $repo = $this->resolveRepository();
            if ($repo === null) {
                return [];
            }
            $all = $repo->findBy($criteria, $orderBy, $limit);
            if (empty($all) && isset($criteria['tenant_id'])) {
                unset($criteria['tenant_id']);
                $all = $repo->findBy($criteria, $orderBy, $limit);
            }
            if ($isShowcase && empty($all)) {
                unset($criteria['show_on_homepage']);
                $all = $repo->findBy($criteria, ['name' => 'ASC'], 10);
            }
            $result = $all;
            if (($params['scope'] ?? '') === 'subcategories' && !empty($params['current_category_id'])) {
                $curId = (int)$params['current_category_id'];
                $result = array_values(array_filter($all, static fn (object $c): bool => (int)($c->parent_id ?? 0) === $curId));
            }

            $this->enrichCategoryCounts($result);

            if ($cache !== null) {
                if (method_exists($cache, 'tags')) {
                    $cache->tags(['categories'])->set($cacheKey, $result, 3600);
                } else {
                    $cache->set($cacheKey, $result, 3600);
                }
            }
            return $result;
        } catch (Throwable $e) {
            $this->logger?->warning($e->getMessage(), ['provider' => 'categories']);
            return [];
        }
    }

    private function enrichCategoryCounts(array $categories): void
    {
        if (empty($categories)) {
            return;
        }

        try {
            $counts = $this->resolveCategoryCounts()?->countsByCategory() ?? [];
            foreach ($categories as $cat) {
                if (is_object($cat)) {
                    $id = (int)($cat->id ?? 0);
                    $cat->threads_count = (int)($counts[$id]['threads'] ?? 0);
                    $cat->posts_count = (int)($counts[$id]['posts'] ?? 0);
                }
            }
        } catch (Throwable $e) {
            $this->logger?->warning($e->getMessage(), ['provider' => 'category_counts']);
        }
    }
}
