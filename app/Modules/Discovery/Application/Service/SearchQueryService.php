<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Modules\Discovery\Application\Port\SearchQueryPortInterface;
use App\Modules\Discovery\Infrastructure\Persistence\DatabaseSearchQueryPort;

final class SearchQueryService
{
    private SearchQueryPortInterface $port;

    public function __construct(?SearchQueryPortInterface $port = null)
    {
        if ($port !== null) {
            $this->port = $port;
        } elseif (function_exists('app') && app()->has(SearchQueryPortInterface::class)) {
            $this->port = app(SearchQueryPortInterface::class);
        } else {
            $this->port = new DatabaseSearchQueryPort();
        }
    }

    public function search(
        string $query,
        string $scope = 'forum',
        ?int $threadId = null,
        int $tenantId = 1,
        ?int $userId = null,
        int $page = 1,
        int $perPage = 20
    ): array {
        $cleanQuery = trim($query);
        $normalizedScope = strtolower($scope);

        if ($normalizedScope === 'thread' && $threadId !== null && $threadId > 0) {
            $data = $this->port->searchThread($threadId, $cleanQuery, $tenantId, $userId, $page, $perPage);
            $data['query'] = $cleanQuery;
            $data['scope'] = 'thread';
            $data['thread_id'] = $threadId;
            return $data;
        }

        $data = $this->port->searchForum($cleanQuery, $tenantId, $userId, $page, $perPage);
        $data['query'] = $cleanQuery;
        $data['scope'] = 'forum';
        $data['thread_id'] = null;
        return $data;
    }
}
