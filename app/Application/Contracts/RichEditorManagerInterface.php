<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface RichEditorManagerInterface
{
    public function handleUpload(array $fileData, ?string $base64Data = null): array;
    public function searchMentions(string $query, int $limit = 8): array;
    public function renderPreview(string $markdown): string;
    public function getEmojiCatalog(): array;
}
