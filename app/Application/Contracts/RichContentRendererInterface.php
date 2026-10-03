<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\DTOs\RichContentContext;

interface RichContentRendererInterface
{
    public function render(string $content, ?RichContentContext $context = null): string;

    public function renderPreview(string $content, ?RichContentContext $context = null): string;

    public function sanitize(string $html): string;

    public function stripFormatting(string $content): string;
}
