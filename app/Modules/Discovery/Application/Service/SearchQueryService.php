<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Modules\Discovery\Application\Port\SearchQueryPortInterface;
use App\Modules\Discovery\Domain\Enums\SearchMode;
use App\Modules\Discovery\Infrastructure\Persistence\DatabaseSearchQueryPort;
use App\Services\PostPageResolver;
use App\Settings\SettingsSchemaManager;

final class SearchQueryService
{
    private SearchQueryPortInterface $port;
    private mixed $settings;

    public function __construct(?SearchQueryPortInterface $port = null, mixed $settings = null)
    {
        if ($port !== null) {
            $this->port = $port;
        } elseif (function_exists('app') && app()->has(SearchQueryPortInterface::class)) {
            $this->port = app(SearchQueryPortInterface::class);
        } else {
            $this->port = new DatabaseSearchQueryPort();
        }

        if ($settings !== null) {
            $this->settings = $settings;
        } elseif (function_exists('app') && app()->has(SettingsSchemaManager::class)) {
            $this->settings = app(SettingsSchemaManager::class);
        } else {
            $this->settings = null;
        }
    }

    public function search(
        string $query,
        string $scope = 'forum',
        ?int $threadId = null,
        int $tenantId = 1,
        ?int $userId = null,
        int $page = 1,
        int $perPage = 20,
        ?int $threadPostsPerPage = null,
        ?int $categoryId = null,
        ?string $author = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?bool $hasSolution = null,
        ?bool $unanswered = null,
        ?bool $hasAttachments = null,
        string $sort = 'relevance',
        SearchMode|string $mode = SearchMode::KEYWORD
    ): array {
        $cleanQuery = trim($query);
        $normalizedScope = strtolower($scope);
        $resolvedMode = $mode instanceof SearchMode
            ? $mode
            : (SearchMode::tryFrom(strtolower(trim($mode))) ?? SearchMode::KEYWORD);
        $resolvedThreadPostsPerPage = $threadPostsPerPage ?? PostPageResolver::resolvePerPage($this->settings);

        if ($normalizedScope === 'blog') {
            return [
                'query' => $cleanQuery,
                'scope' => 'blog',
                'mode' => $resolvedMode->value,
                'thread_id' => null,
                'results' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => 0,
            ];
        }

        if ($normalizedScope === 'thread') {
            if ($threadId !== null && $threadId > 0) {
                $data = $this->port->searchThread($threadId, $cleanQuery, $tenantId, $userId, $page, $perPage, $resolvedThreadPostsPerPage);
                $data['query'] = $cleanQuery;
                $data['scope'] = 'thread';
                $data['mode'] = $resolvedMode->value;
                $data['thread_id'] = $threadId;
                return $data;
            }

            $data = $this->port->searchForum(
                $cleanQuery,
                $tenantId,
                $userId,
                $page,
                $perPage,
                $resolvedThreadPostsPerPage,
                $categoryId,
                $author,
                $dateFrom,
                $dateTo,
                $hasSolution,
                $unanswered,
                $hasAttachments,
                $sort
            );
            $data['query'] = $cleanQuery;
            $data['scope'] = 'forum';
            $data['mode'] = $resolvedMode->value;
            $data['thread_id'] = null;
            $data['warning'] = 'invalid_thread_scope';
            return $data;
        }

        $data = $this->port->searchForum(
            $cleanQuery,
            $tenantId,
            $userId,
            $page,
            $perPage,
            $resolvedThreadPostsPerPage,
            $categoryId,
            $author,
            $dateFrom,
            $dateTo,
            $hasSolution,
            $unanswered,
            $hasAttachments,
            $sort
        );
        $data['query'] = $cleanQuery;
        $data['scope'] = 'forum';
        $data['mode'] = $resolvedMode->value;
        $data['thread_id'] = null;
        return $data;
    }
}

