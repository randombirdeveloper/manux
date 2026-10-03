<?php

declare(strict_types=1);

namespace App\Application\DTOs;

final class RichContentContext
{
    public function __construct(
        public readonly string $contentFormat = 'markdown_v1',
        public readonly ?int $viewerUserId = null,
        public readonly ?int $threadId = null,
        public readonly ?int $postId = null,
        public readonly bool $allowEmbeds = true,
        public readonly bool $allowSpoilers = true,
        public readonly bool $allowMentions = true,
        public readonly bool $allowImages = true,
        public readonly bool $allowTables = true,
        public readonly string $locale = 'tr',
        public readonly array $extra = []
    ) {
    }

    public static function create(array $data = []): self
    {
        return new self(
            contentFormat: (string)($data['content_format'] ?? $data['contentFormat'] ?? 'markdown_v1'),
            viewerUserId: isset($data['viewer_user_id']) ? (int)$data['viewer_user_id'] : (isset($data['viewerUserId']) ? (int)$data['viewerUserId'] : null),
            threadId: isset($data['thread_id']) ? (int)$data['thread_id'] : (isset($data['threadId']) ? (int)$data['threadId'] : null),
            postId: isset($data['post_id']) ? (int)$data['post_id'] : (isset($data['postId']) ? (int)$data['postId'] : null),
            allowEmbeds: (bool)($data['allow_embeds'] ?? $data['allowEmbeds'] ?? true),
            allowSpoilers: (bool)($data['allow_spoilers'] ?? $data['allowSpoilers'] ?? true),
            allowMentions: (bool)($data['allow_mentions'] ?? $data['allowMentions'] ?? true),
            allowImages: (bool)($data['allow_images'] ?? $data['allowImages'] ?? true),
            allowTables: (bool)($data['allow_tables'] ?? $data['allowTables'] ?? true),
            locale: (string)($data['locale'] ?? 'tr'),
            extra: (array)($data['extra'] ?? [])
        );
    }
}
