<?php

declare(strict_types=1);

namespace App\Modules\Discovery\DTO;

final readonly class SearchResult
{
    public function __construct(
        public string $query,
        public string $scope,
        public ?int $threadId,
        public ?int $categoryId,
        public string $sort,
        public array $results,
        public int $total,
        public int $page,
        public int $perPage,
        public int $totalPages,
        public string $state,
        public string $error = '',
        public string $warning = '',
        public array $categories = [],
        public ?string $author = null,
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public ?bool $hasSolution = null,
        public ?bool $unanswered = null,
        public ?bool $hasAttachments = null,
        public string $view = 'compact',
    ) {
    }

    public function toViewArray(): array
    {
        return [
            'query' => $this->query,
            'scope' => $this->scope,
            'thread_id' => $this->threadId,
            'category_id' => $this->categoryId,
            'sort' => $this->sort,
            'results' => $this->results,
            'total' => $this->total,
            'page' => $this->page,
            'per_page' => $this->perPage,
            'perPage' => $this->perPage,
            'total_pages' => $this->totalPages,
            'totalPages' => $this->totalPages,
            'state' => $this->state,
            'error' => $this->error,
            'warning' => $this->warning,
            'categories' => $this->categories,
            'author' => $this->author,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'has_solution' => $this->hasSolution,
            'unanswered' => $this->unanswered,
            'has_attachments' => $this->hasAttachments,
            'view' => $this->view,
            'view_mode' => $this->view,
            'pageTitle' => (string)__('search_engine.title'),
            'hideGlobalStats' => true,
            'showGlobalStats' => false,
        ];
    }
}
