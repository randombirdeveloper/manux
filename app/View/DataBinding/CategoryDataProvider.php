<?php

declare(strict_types=1);

namespace App\View\DataBinding;

use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use Throwable;

class CategoryDataProvider implements DataProviderInterface
{
    private ?CategoryRepositoryInterface $categories;

    public function __construct(?CategoryRepositoryInterface $categories = null)
    {
        $this->categories = $categories;
    }

    private function resolveRepository(): ?CategoryRepositoryInterface
    {
        if ($this->categories === null && function_exists('app') && app()->has(CategoryRepositoryInterface::class)) {
            $this->categories = app(CategoryRepositoryInterface::class);
        }
        return $this->categories;
    }

    public function getName(): string
    {
        return 'categories';
    }

    public function getData(array $params = []): array
    {
        $criteria = [];
        if (isset($params['is_active'])) {
            $criteria['is_active'] = (int)$params['is_active'];
        }
        if (isset($params['parent_id'])) {
            $criteria['parent_id'] = $params['parent_id'] === 0 ? null : (int)$params['parent_id'];
        } elseif (($params['scope'] ?? '') === 'root') {
            $criteria['parent_id'] = null;
        }

        try {
            $repo = $this->resolveRepository();
            if ($repo === null) {
                return [];
            }
            $all = $repo->findBy($criteria, ['name' => 'ASC']);
            if (($params['scope'] ?? '') === 'subcategories' && !empty($params['current_category_id'])) {
                $curId = (int)$params['current_category_id'];
                return array_values(array_filter($all, static fn(object $c): bool => (int)($c->parent_id ?? 0) === $curId));
            }
            return $all;
        } catch (Throwable $e) {
            if (function_exists('app') && app()->has(\App\Logging\Logger::class)) {
                app(\App\Logging\Logger::class)->warning($e->getMessage(), ['provider' => 'categories']);
            }
            return [];
        }
    }
}
