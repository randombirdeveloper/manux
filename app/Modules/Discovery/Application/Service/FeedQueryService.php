<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Modules\Discovery\Application\Port\FeedQueryPortInterface;

class FeedQueryService
{
    private FeedQueryPortInterface $port;

    public function __construct(?FeedQueryPortInterface $port = null)
    {
        $this->port = $port ?? (function_exists('app') && app()->has(FeedQueryPortInterface::class) ? app(FeedQueryPortInterface::class) : null);
    }

    public function getRecentThreads(int $limit = 20): array
    {
        return $this->port->getRecentThreads($limit);
    }

    public function getCategoryThreads(string $categorySlug, int $limit = 20): array
    {
        return $this->port->getCategoryThreads($categorySlug, $limit);
    }

    public function getThreadReplies(int $threadId, int $limit = 50): array
    {
        return $this->port->getThreadReplies($threadId, $limit);
    }
}
