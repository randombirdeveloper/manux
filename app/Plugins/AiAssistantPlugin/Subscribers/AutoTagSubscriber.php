<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Subscribers;

use App\Domain\Entities\Tag;
use App\Logging\Logger;
use App\Modules\Forum\Domain\Event\ThreadCreated;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadTagRepositoryInterface;
use App\Plugins\AiAssistantPlugin\Services\AiProviderInterface;
use Throwable;

final class AutoTagSubscriber
{
    public function __construct(
        private readonly TagRepositoryInterface $tagRepository,
        private readonly ThreadTagRepositoryInterface $threadTagRepository,
        private readonly AiProviderInterface $provider,
        private readonly Logger $logger
    ) {
    }

    public function onThreadCreated(ThreadCreated $event): void
    {
        $tags = $this->tagRepository->findAll();
        $available = [];
        foreach ($tags as $tag) {
            if ($tag instanceof Tag && $tag->is_active) {
                $available[$tag->name] = (int)$tag->id;
            }
        }

        try {
            $tagIds = [];
            foreach ($this->provider->suggestTags($event->title, array_keys($available)) as $tagName) {
                $tagId = $available[$tagName] ?? 0;
                if ($tagId > 0) {
                    $tagIds[] = $tagId;
                }
            }
            if ($tagIds !== []) {
                $this->threadTagRepository->syncTags($event->thread_id, $tagIds);
            }
        } catch (Throwable $exception) {
            $this->logger->warning(__('errors.ai_request_failed'), ['exception' => $exception->getMessage()]);
        }
    }
}
