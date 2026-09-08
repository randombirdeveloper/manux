<?php

declare(strict_types=1);

namespace App\View\DataBinding;

use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use Throwable;

class ThreadDataProvider implements DataProviderInterface
{
    private ?ThreadRepositoryInterface $threads;

    public function __construct(?ThreadRepositoryInterface $threads = null)
    {
        $this->threads = $threads;
    }

    private function resolveRepository(): ?ThreadRepositoryInterface
    {
        if ($this->threads === null && function_exists('app') && app()->has(ThreadRepositoryInterface::class)) {
            $this->threads = app(ThreadRepositoryInterface::class);
        }
        return $this->threads;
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

        $criteria = [];
        if (!empty($params['category_id']) && (int)$params['category_id'] > 0) {
            $criteria['category_id'] = (int)$params['category_id'];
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
            'new', 'created_at' => ['created_at' => 'DESC'],
            'views' => ['views' => 'DESC'],
            'oldest' => ['id' => 'ASC'],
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
                $users = app()->has(\App\Domain\Repositories\UserRepositoryInterface::class) ? app(\App\Domain\Repositories\UserRepositoryInterface::class) : null;
                $prefixes = app()->has(\App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface::class) ? app(\App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface::class) : null;
                $posts = app()->has(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class) ? app(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class) : null;
                return \App\Services\ThreadListEnricher::enrich($threads, $translator, $users, $prefixes, $posts);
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
