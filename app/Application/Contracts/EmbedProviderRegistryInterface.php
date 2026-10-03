<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\DTOs\EmbedDescriptor;
use App\Application\DTOs\RichContentContext;

interface EmbedProviderRegistryInterface
{
    public function resolve(string $urlOrMarkdown): ?EmbedDescriptor;

    public function parseUrl(string $url): ?EmbedDescriptor;

    public function renderEmbed(EmbedDescriptor $descriptor, ?RichContentContext $context = null): string;

    public function isSupportedProvider(string $provider): bool;

    public function getSupportedProviders(): array;
}
