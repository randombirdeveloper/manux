<?php

declare(strict_types=1);

namespace App\Application\Feed;

use App\Database\Connection;
use App\Infrastructure\Persistence\DatabaseFeedQueryPort;

final class FeedQueryService
{
    private FeedQueryPortInterface $port;

    public function __construct(FeedQueryPortInterface|Connection $portOrConnection)
    {
        $this->port = ($portOrConnection instanceof Connection)
            ? new DatabaseFeedQueryPort($portOrConnection)
            : $portOrConnection;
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
