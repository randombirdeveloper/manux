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
        try {
            $repo = $this->resolveRepository();
            return $repo !== null ? $repo->findBy([], ['name' => 'ASC']) : [];
        } catch (Throwable $e) {
            if (function_exists('app') && app()->has(\App\Logging\Logger::class)) {
                app(\App\Logging\Logger::class)->warning($e->getMessage(), ['provider' => 'categories']);
            }
            return [];
        }
    }
}
