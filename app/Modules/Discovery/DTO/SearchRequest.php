<?php

declare(strict_types=1);

namespace App\Modules\Discovery\DTO;

use App\Modules\Discovery\Domain\Enums\SearchMode;

final class SearchRequest
{
    public function __construct(
        public readonly string $query = '',
        public readonly string $scope = 'forum',
        public readonly ?int $threadId = null,
        public readonly ?int $categoryId = null,
        public readonly string $sort = 'relevance',
        public readonly int $page = 1,
        public readonly int $perPage = 20,
        public readonly ?string $author = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly ?bool $hasSolution = null,
        public readonly ?bool $unanswered = null,
        public readonly ?bool $hasAttachments = null,
        public readonly string $view = 'compact',
        public readonly ?string $validationError = null,
        public readonly SearchMode $mode = SearchMode::KEYWORD
    ) {
    }

    public function isValid(): bool
    {
        return $this->validationError === null;
    }

    public static function fromQueryParams(array $params): self
    {
        return self::fromArray($params);
    }

    public static function fromArray(array $params): self
    {
        $rawQuery = $params['q'] ?? ($params['query'] ?? '');
        if (is_array($rawQuery)) {
            return new self(
                query: '',
                scope: 'forum',
                validationError: 'invalid_query_format'
            );
        }

        $cleanQuery = trim((string)$rawQuery);
        $cleanQuery = (string)(preg_replace('/\s+/', ' ', $cleanQuery) ?? $cleanQuery);
        if (mb_strlen($cleanQuery, 'UTF-8') > 200) {
            $cleanQuery = mb_substr($cleanQuery, 0, 200, 'UTF-8');
        }

        $rawScope = $params['scope'] ?? 'forum';
        if (is_array($rawScope)) {
            return new self(
                query: $cleanQuery,
                scope: 'forum',
                validationError: 'invalid_scope_format'
            );
        }

        $scope = strtolower(trim((string)$rawScope));
        if ($scope === '') {
            $scope = 'forum';
        }

        $allowedScopes = ['forum', 'thread', 'blog', 'all', 'omni', 'media', 'anime', 'lore', 'wiki', 'user', 'member', 'post'];
        if (!in_array($scope, $allowedScopes, true)) {
            return new self(
                query: $cleanQuery,
                scope: 'forum',
                validationError: 'invalid_scope'
            );
        }

        $threadId = null;
        if (isset($params['thread_id'])) {
            if (is_array($params['thread_id']) || !is_numeric($params['thread_id'])) {
                return new self(
                    query: $cleanQuery,
                    scope: $scope,
                    validationError: 'invalid_thread_id'
                );
            }
            $parsedThreadId = (int)$params['thread_id'];
            if ($scope === 'thread' && $parsedThreadId <= 0) {
                return new self(
                    query: $cleanQuery,
                    scope: $scope,
                    validationError: 'invalid_thread_id'
                );
            }
            $threadId = $parsedThreadId > 0 ? $parsedThreadId : null;
        } elseif ($scope === 'thread') {
            return new self(
                query: $cleanQuery,
                scope: $scope,
                validationError: 'missing_thread_id'
            );
        }

        $categoryId = null;
        if (isset($params['category_id']) && !is_array($params['category_id']) && is_numeric($params['category_id'])) {
            $parsedCatId = (int)$params['category_id'];
            if ($parsedCatId > 0) {
                $categoryId = $parsedCatId;
            }
        }

        $rawSort = $params['sort'] ?? null;
        $sort = is_string($rawSort) ? strtolower(trim($rawSort)) : '';
        $validSorts = ['relevance', 'newest', 'oldest'];
        if (!in_array($sort, $validSorts, true)) {
            $sort = $scope === 'thread' ? 'oldest' : 'relevance';
        }

        $rawPage = $params['page'] ?? 1;
        if (is_array($rawPage)) {
            $page = 1;
        } elseif (is_numeric($rawPage)) {
            $page = max(1, min(10000, (int)$rawPage));
        } else {
            $page = 1;
        }

        $author = isset($params['author']) && is_string($params['author']) ? trim($params['author']) : null;
        if ($author !== null) {
            $author = mb_substr($author, 0, 80, 'UTF-8');
            if ($author === '') {
                $author = null;
            }
        }

        $dateFrom = null;
        if (isset($params['date_from']) && is_string($params['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $params['date_from'])) {
            $dateFrom = $params['date_from'];
        }

        $dateTo = null;
        if (isset($params['date_to']) && is_string($params['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $params['date_to'])) {
            $dateTo = $params['date_to'];
        }

        $hasSolution = !empty($params['has_solution']) ? true : null;
        $unanswered = !empty($params['unanswered']) ? true : null;
        $hasAttachments = !empty($params['has_attachments']) ? true : null;

        $rawView = $params['view'] ?? 'compact';
        $view = in_array($rawView, ['card', 'compact'], true) ? $rawView : 'compact';

        $rawMode = is_string($params['mode'] ?? null) ? strtolower(trim($params['mode'])) : '';
        $mode = SearchMode::tryFrom($rawMode) ?? SearchMode::KEYWORD;

        return new self(
            query: $cleanQuery,
            scope: $scope,
            threadId: $threadId,
            categoryId: $categoryId,
            sort: $sort,
            page: $page,
            perPage: 20,
            author: $author,
            dateFrom: $dateFrom,
            dateTo: $dateTo,
            hasSolution: $hasSolution,
            unanswered: $unanswered,
            hasAttachments: $hasAttachments,
            view: $view,
            mode: $mode
        );
    }
}

