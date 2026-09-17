<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

final readonly class ForumLayoutContext
{
    public function __construct(
        public string $tenantId,
        public string $themeName,
        public ForumLayoutMode $layout,
        public int $version = 1
    ) {
    }

    public function isSidebar(): bool
    {
        return $this->layout->isSidebar();
    }

    public function isClassic(): bool
    {
        return $this->layout->isClassic();
    }

    public function withMode(ForumLayoutMode $layout): self
    {
        return new self(
            tenantId: $this->tenantId,
            themeName: $this->themeName,
            layout: $layout,
            version: $this->version
        );
    }

    public function withVersion(int $version): self
    {
        return new self(
            tenantId: $this->tenantId,
            themeName: $this->themeName,
            layout: $this->layout,
            version: $version
        );
    }
}
