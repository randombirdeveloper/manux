<?php

declare(strict_types=1);

namespace App\Plugins\Contracts;

interface ContentBlockContributorInterface
{
    public function getContentBlockTypes(): array;

    public function renderContentBlock(string $type, array $attributes, string $content, ?int $userId = null): string;

    public function renderContentBlockPlaceholder(string $type, array $attributes = []): string;
}
