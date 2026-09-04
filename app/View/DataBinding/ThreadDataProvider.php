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
        try {
            $repo = $this->resolveRepository();
            return $repo !== null ? $repo->findBy(['is_locked' => 0], ['id' => 'DESC'], $limit, $offset) : [];
        } catch (Throwable $e) {
            if (function_exists('app') && app()->has(\App\Logging\Logger::class)) {
                app(\App\Logging\Logger::class)->warning($e->getMessage(), ['provider' => 'threads']);
            }
            return [];
        }
    }
}
