<?php

declare(strict_types=1);

namespace App\View\DataBinding;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Http\Helpers\WebAuthHelper;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use Throwable;

class ThreadDataProvider implements DataProviderInterface
{
    private ?ThreadRepositoryInterface $threads;
    private ?CategoryRepositoryInterface $categories;
    private ?PrincipalAuthorizationInterface $authorization;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?CategoryRepositoryInterface $categories = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $this->threads = $threads;
        $this->categories = $categories;
        $this->authorization = $authorization;
    }

    private function resolveRepository(): ?ThreadRepositoryInterface
    {
        if ($this->threads === null && function_exists('app') && app()->has(ThreadRepositoryInterface::class)) {
            $this->threads = app(ThreadRepositoryInterface::class);
        }
        return $this->threads;
    }

    private function resolveCategoryRepository(): ?CategoryRepositoryInterface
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

    public function getName(): string
    {
        return 'threads';
    }

    public function getData(array $params = []): array
    {
        $limit = (int)($params['limit'] ?? 10);
        $offset = max(0, (int)($params['offset'] ?? 0));
        $limit = max(1, min($limit, 100));

        $currentUserId = function_exists('current_user_id') ? (current_user_id() ?? 0) : (WebAuthHelper::getUserId() ?? 0);
        $isRuntimeHttp = !defined('PHPUNIT_COMPOSER_INSTALL')
            && !defined('__PHPUNIT_PHAR__')
            && ((string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production')) !== 'testing';
        $locale = function_exists('app') && app()->has(\App\I18n\Translator::class)
            ? app(\App\I18n\Translator::class)->getLocale()
            : 'tr';
        $cacheKey = 'threads:provider:v2:' . $locale . ':' . md5((string)json_encode($params));

        if ($isRuntimeHttp && $currentUserId === 0 && function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)) {
            try {
                $cached = app(\App\Cache\HybridCacheManager::class)->get($cacheKey);
                if (is_array($cached)) {
                    return $cached;
                }
            } catch (Throwable) {
                $cached = null;
            }
        }

        $auth = $this->resolveAuthorization();
        $canManageThreads = $auth !== null && $currentUserId > 0 && $auth->allows($currentUserId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE);
        $canManageCategories = $auth !== null && $currentUserId > 0 && $auth->allows($currentUserId, \App\Domain\Enums\SystemCapability::CATEGORY_MANAGE);

        $categoryRepo = $this->resolveCategoryRepository();
        $accessibleCategoryIds = [];
        if ($categoryRepo !== null) {
            $catCriteria = $canManageCategories ? [] : ['is_active' => 1];
            $accessibleCats = $categoryRepo->findBy($catCriteria);
            $accessibleCategoryIds = array_values(array_filter(array_map(
                static fn (object $c): int => (int)($c->id ?? 0),
                $accessibleCats
            )));
        }

        $criteria = [];
        if (!empty($params['category_id']) && (int)$params['category_id'] > 0) {
            $targetCatId = (int)$params['category_id'];
            if (!empty($accessibleCategoryIds) && !in_array($targetCatId, $accessibleCategoryIds, true)) {
                return [];
            }
            $criteria['category_id'] = $targetCatId;
        } elseif (!empty($accessibleCategoryIds)) {
            $criteria['category_id'] = $accessibleCategoryIds;
        } elseif ($categoryRepo !== null) {
            return [];
        }

        if (!$canManageThreads) {
            if ($currentUserId > 0) {
                $criteria['$or'] = [
                    ['is_private' => 0],
                    ['user_id' => $currentUserId],
                ];
            } else {
                $criteria['is_private'] = 0;
            }
        }

        if (!empty($params['exclude_pinned'])) {
            $criteria['is_pinned'] = 0;
        } elseif (!empty($params['only_pinned'])) {
            $criteria['is_pinned'] = 1;
        }
        if (!empty($params['prefix_id']) && (int)$params['prefix_id'] > 0) {
            $criteria['prefix_id'] = (int)$params['prefix_id'];
        }
        if (isset($params['is_locked'])) {
            $criteria['is_locked'] = (int)$params['is_locked'];
        }

        $sort = (string)($params['sort'] ?? 'recent');
        $orderBy = match ($sort) {
            'latest', 'new', 'created_at' => ['created_at' => 'DESC', 'id' => 'DESC'],
            'views' => ['views' => 'DESC', 'id' => 'DESC'],
            'oldest' => ['created_at' => 'ASC', 'id' => 'ASC'],
            default => ['id' => 'DESC'],
        };

        try {
            $repo = $this->resolveRepository();
            if ($repo === null) {
                return [];
            }
            $threads = $repo->findBy($criteria, $orderBy, $limit, $offset);
            if (!empty($params['enrich']) && function_exists('app') && app()->has(\App\I18n\Translator::class)) {
                $translator = app(\App\I18n\Translator::class);
                $users = app()->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class) ? app(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class) : null;
                $prefixes = app()->has(\App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface::class) ? app(\App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface::class) : null;
                $posts = app()->has(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class) ? app(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class) : null;
                $threads = \App\Services\ThreadListEnricher::enrich($threads, $translator, $users, $prefixes, $posts, $categoryRepo);
            }
            if ($isRuntimeHttp && $currentUserId === 0 && function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)) {
                try {
                    app(\App\Cache\HybridCacheManager::class)->set($cacheKey, $threads, 30, ['threads', 'categories']);
                } catch (Throwable) {
                    $isRuntimeHttp = false;
                }
            }
            return $threads;
        } catch (Throwable $e) {
            if (function_exists('app') && app()->has(\App\Logging\Logger::class)) {
                app(\App\Logging\Logger::class)->warning($e->getMessage(), ['provider' => 'threads']);
            }
            return [];
        }
    }
}
