<?php

declare(strict_types=1);

namespace App\Application\Admin\Categories;

final readonly class CategoryWriteData
{
    public function __construct(
        public string $name,
        public ?string $slug,
        public ?string $description,
        public ?int $parentId,
        public ?string $icon,
        public ?string $image,
        public bool $imageWasProvided,
        public ?string $iconType,
        public ?string $layoutType,
        public ?int $orderPosition,
        public ?string $accessType,
        public bool $active,
        public array $roles,
        public bool $rolesWereProvided,
        public bool $isPopular = false,
        public ?string $bannerImage = null,
        public bool $bannerImageWasProvided = false,
        public bool $showOnHomepage = false,
        public int $homepageOrder = 0,
        public string $homepageVariant = 'standard',
        public ?string $homepageLabel = null,
        public ?string $sectionKey = null,
        public ?string $allowedContentTypes = null
    ) {
    }
}
