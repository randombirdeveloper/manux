<?php

declare(strict_types=1);

namespace App\Application\DTOs;

final class EditorMedia
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $kind,
        public readonly string $name,
        public readonly int $size,
        public readonly string $mimeType,
        public readonly string $status,
        public readonly array $urls,
        public readonly string $markdown,
        public readonly ?string $alt = null,
        public readonly ?string $caption = null
    ) {
    }

    public static function create(array $data): self
    {
        $id = isset($data['id']) ? (int)$data['id'] : null;
        $urls = (array)($data['urls'] ?? []);
        $origUrl = (string)($urls['original'] ?? $data['url'] ?? '');
        $alt = (string)($data['alt'] ?? $data['name'] ?? 'image');
        $caption = isset($data['caption']) ? (string)$data['caption'] : null;
        $markdown = (string)($data['markdown'] ?? '');

        if ($markdown === '' && $origUrl !== '') {
            $captionAttr = $caption !== null && $caption !== '' ? ' "' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '"' : '';
            $markdown = '![' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '](' . $origUrl . $captionAttr . ')';
        }

        return new self(
            id: $id,
            kind: (string)($data['kind'] ?? 'image'),
            name: (string)($data['name'] ?? 'image.png'),
            size: (int)($data['size'] ?? 0),
            mimeType: (string)($data['mime_type'] ?? $data['mimeType'] ?? 'image/png'),
            status: (string)($data['status'] ?? 'pending'),
            urls: $urls,
            markdown: $markdown,
            alt: $alt,
            caption: $caption
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'name' => $this->name,
            'size' => $this->size,
            'mime_type' => $this->mimeType,
            'status' => $this->status,
            'urls' => $this->urls,
            'markdown' => $this->markdown,
            'alt' => $this->alt,
            'caption' => $this->caption,
        ];
    }
}
