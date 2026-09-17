<?php

declare(strict_types=1);

namespace App\Seo;

final class SeoPageContext
{
    public function __construct(
        public readonly int $tenantId,
        public readonly string $routeName,
        public readonly string $locale,
        public readonly ?int $page,
        public readonly array $queryParams,
        public readonly string $visibility,
        public readonly ?string $contentType,
        public readonly mixed $entity,
        public readonly ?string $revision,
        public readonly string $baseUrl,
        public readonly string $requestPath,
    ) {
    }

    public function isDefaultLocale(string $defaultLocale): bool
    {
        return $this->locale === $defaultLocale;
    }

    public function isFirstPage(): bool
    {
        return $this->page === null || $this->page <= 1;
    }

    public function isPaginated(): bool
    {
        return $this->page !== null && $this->page > 1;
    }
}
