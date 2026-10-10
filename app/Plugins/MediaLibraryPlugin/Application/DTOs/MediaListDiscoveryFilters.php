<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\DTOs;

final class MediaListDiscoveryFilters
{
    private const ALLOWED_KINDS = ['all', 'collection', 'tier'];
    private const ALLOWED_MEDIA = ['all', 'anime', 'manga', 'mixed'];
    private const ALLOWED_VISIBILITIES = ['all', 'public', 'friends_only'];
    private const ALLOWED_SORTS = ['updated_desc', 'created_desc', 'likes_desc', 'items_desc'];

    private ?string $query;
    private string $kind;
    private string $mediaProfile;
    private string $visibility;
    private string $sort;
    private int $page;
    private int $perPage;

    public function __construct(
        ?string $query = null,
        string $kind = 'all',
        string $mediaProfile = 'all',
        string $visibility = 'all',
        string $sort = 'updated_desc',
        int $page = 1,
        int $perPage = 24
    ) {
        $trimmedQuery = $query !== null ? trim($query) : null;
        if ($trimmedQuery !== null && $trimmedQuery !== '') {
            $this->query = mb_substr($trimmedQuery, 0, 100);
        } else {
            $this->query = null;
        }

        $kindLower = strtolower(trim($kind));
        $this->kind = in_array($kindLower, self::ALLOWED_KINDS, true) ? $kindLower : 'all';

        $mediaLower = strtolower(trim($mediaProfile));
        $this->mediaProfile = in_array($mediaLower, self::ALLOWED_MEDIA, true) ? $mediaLower : 'all';

        $visLower = strtolower(trim($visibility));
        $this->visibility = in_array($visLower, self::ALLOWED_VISIBILITIES, true) ? $visLower : 'all';

        $sortLower = strtolower(trim($sort));
        $this->sort = in_array($sortLower, self::ALLOWED_SORTS, true) ? $sortLower : 'updated_desc';

        $this->page = max(1, $page);
        $this->perPage = min(48, max(1, $perPage));
    }

    public static function fromArray(array $params): self
    {
        return new self(
            query: isset($params['q']) ? (string)$params['q'] : (isset($params['query']) ? (string)$params['query'] : null),
            kind: (string)($params['kind'] ?? 'all'),
            mediaProfile: (string)($params['media'] ?? ($params['media_profile'] ?? 'all')),
            visibility: (string)($params['visibility'] ?? 'all'),
            sort: (string)($params['sort'] ?? 'updated_desc'),
            page: isset($params['page']) ? (int)$params['page'] : 1,
            perPage: isset($params['per_page']) ? (int)$params['per_page'] : 24
        );
    }

    public function getQuery(): ?string
    {
        return $this->query;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function getMediaProfile(): string
    {
        return $this->mediaProfile;
    }

    public function getVisibility(): string
    {
        return $this->visibility;
    }

    public function getSort(): string
    {
        return $this->sort;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getOffset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function hasActiveFilters(): bool
    {
        return $this->query !== null
            || $this->kind !== 'all'
            || $this->mediaProfile !== 'all'
            || $this->visibility !== 'all'
            || $this->sort !== 'updated_desc';
    }

    public function toArray(): array
    {
        return [
            'q' => $this->query,
            'kind' => $this->kind,
            'media' => $this->mediaProfile,
            'visibility' => $this->visibility,
            'sort' => $this->sort,
            'page' => $this->page,
            'per_page' => $this->perPage,
        ];
    }
}
