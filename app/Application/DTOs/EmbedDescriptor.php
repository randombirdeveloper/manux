<?php

declare(strict_types=1);

namespace App\Application\DTOs;

final class EmbedDescriptor
{
    public function __construct(
        public readonly string $provider,
        public readonly string $id,
        public readonly string $kind = 'video',
        public readonly string $title = '',
        public readonly ?string $url = null,
        public readonly array $params = [],
        public readonly bool $isValid = true
    ) {
    }

    public static function create(array $data): self
    {
        return new self(
            provider: strtolower(trim((string)($data['provider'] ?? ''))),
            id: trim((string)($data['id'] ?? '')),
            kind: strtolower(trim((string)($data['kind'] ?? 'video'))),
            title: trim((string)($data['title'] ?? '')),
            url: isset($data['url']) ? (string)$data['url'] : null,
            params: (array)($data['params'] ?? []),
            isValid: (bool)($data['isValid'] ?? $data['is_valid'] ?? true)
        );
    }

    public function toMarkdown(): string
    {
        $parts = [
            'provider="' . $this->provider . '"',
            'id="' . $this->id . '"',
            'kind="' . $this->kind . '"',
        ];

        if ($this->title !== '') {
            $parts[] = 'title="' . htmlspecialchars($this->title, ENT_QUOTES, 'UTF-8') . '"';
        }

        return '[[embed ' . implode(' ', $parts) . ']]';
    }

    public function toArray(): array
    {
        return [
            'provider' => $this->provider,
            'id' => $this->id,
            'kind' => $this->kind,
            'title' => $this->title,
            'url' => $this->url,
            'params' => $this->params,
            'is_valid' => $this->isValid,
        ];
    }
}
