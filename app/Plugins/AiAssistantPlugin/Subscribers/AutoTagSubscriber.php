<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Subscribers;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Tag;
use App\Domain\Entities\ThreadTag;
use App\Events\ThreadCreatedEvent;
use App\Logging\Logger;
use App\Plugins\AiAssistantPlugin\Services\AiProviderInterface;
use Throwable;

final class AutoTagSubscriber
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly AiProviderInterface $provider,
        private readonly Logger $logger
    ) {
    }

    public function onThreadCreated(ThreadCreatedEvent $event): void
    {
        $tags = $this->entities->findAll(Tag::class);
        $available = [];
        foreach ($tags as $tag) {
            if ($tag instanceof Tag && $tag->is_active) {
                $available[$tag->name] = (int)$tag->id;
            }
        }

        try {
            foreach ($this->provider->suggestTags($event->title, array_keys($available)) as $tagName) {
                $threadTag = new ThreadTag();
                $threadTag->thread_id = $event->thread_id;
                $threadTag->tag_id = $available[$tagName] ?? 0;
                if ($threadTag->tag_id > 0) {
                    $this->entities->persist($threadTag);
                }
            }
            $this->entities->flush();
        } catch (Throwable $exception) {
            $this->logger->warning(__('errors.ai_request_failed'), ['exception' => $exception->getMessage()]);
        }
    }
}
