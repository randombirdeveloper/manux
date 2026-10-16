<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Service;

use App\Domain\Entities\Post;

final class MultiQuoteService
{
    private array $userQueues = [];

    public function addPostToQuoteQueue(
        int $userId,
        Post $post,
        ?string $selectedSnippet = null
    ): array {
        $postId = (int)($post->id ?? 0);
        if ($userId <= 0 || $postId <= 0) {
            return [];
        }

        $author = (string)($post->author_name ?? ('user_' . $post->user_id));
        $content = $selectedSnippet !== null && trim($selectedSnippet) !== ''
            ? trim($selectedSnippet)
            : trim($post->content);

        $item = [
            'post_id' => $postId,
            'thread_id' => $post->thread_id,
            'author_name' => $author,
            'content' => $content,
            'is_partial' => $selectedSnippet !== null && trim($selectedSnippet) !== '',
        ];

        $this->userQueues[$userId][$postId] = $item;

        return array_values($this->userQueues[$userId]);
    }

    public function removePostFromQuoteQueue(int $userId, int $postId): array
    {
        unset($this->userQueues[$userId][$postId]);
        return array_values($this->userQueues[$userId] ?? []);
    }

    public function getQueuedQuotes(int $userId): array
    {
        return array_values($this->userQueues[$userId] ?? []);
    }

    public function clearQueue(int $userId): void
    {
        unset($this->userQueues[$userId]);
    }

    public function formatSelectiveQuote(string $authorUsername, int $postId, string $selectedText): string
    {
        $cleanAuthor = preg_replace('/[^a-zA-Z0-9_\-. ]/', '', $authorUsername) ?: 'Member';
        $cleanBody = trim($selectedText);
        if ($cleanBody === '') {
            return '';
        }

        return "> **[{$cleanAuthor}](#post-{$postId})**:\n> " . str_replace("\n", "\n> ", $cleanBody) . "\n\n";
    }

    public function formatMultiQuotePayload(int $userId, bool $clearAfterFormat = true): string
    {
        $items = $this->getQueuedQuotes($userId);
        if (empty($items)) {
            return '';
        }

        $blocks = [];
        foreach ($items as $item) {
            $block = $this->formatSelectiveQuote(
                (string)$item['author_name'],
                (int)$item['post_id'],
                (string)$item['content']
            );
            if ($block !== '') {
                $blocks[] = trim($block);
            }
        }

        if ($clearAfterFormat) {
            $this->clearQueue($userId);
        }

        return empty($blocks) ? '' : (implode("\n\n", $blocks) . "\n\n");
    }
}
