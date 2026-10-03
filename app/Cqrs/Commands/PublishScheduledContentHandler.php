<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Announcement;
use App\Domain\Entities\Thread;
use App\Domain\Events\AnnouncementPublishedEvent;
use App\Domain\Events\ThreadPublishedEvent;
use App\Events\EventDispatcher;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\Operations\Domain\Repository\AnnouncementRepositoryInterface;

class PublishScheduledContentHandler implements CommandHandlerInterface
{
    private ThreadRepositoryInterface $threads;
    private ?AnnouncementRepositoryInterface $announcements;
    private ?EventDispatcher $dispatcher;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?AnnouncementRepositoryInterface $announcements = null,
        ?EventDispatcher $dispatcher = null
    ) {
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
        $this->announcements = $announcements ?? (function_exists('app') && app()->has(AnnouncementRepositoryInterface::class) ? app(AnnouncementRepositoryInterface::class) : null);
        $this->dispatcher = $dispatcher ?? (function_exists('app') && app()->has(EventDispatcher::class) ? app(EventDispatcher::class) : null);
    }

    public function handle(object $command): array
    {
        if (!$command instanceof PublishScheduledContentCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . PublishScheduledContentCommand::class);
        }

        $now = time();
        $threadsPublished = 0;
        $announcementsPublished = 0;

        $scheduledThreads = $this->threads->findBy(['publication_status' => 'scheduled']);
        foreach ($scheduledThreads as $thread) {
            if (!$thread instanceof Thread) {
                continue;
            }

            $publishAtTimestamp = !empty($thread->publish_at) ? strtotime((string)$thread->publish_at) : 0;
            if ($publishAtTimestamp > 0 && $publishAtTimestamp <= $now) {
                $thread->publication_status = 'published';
                $thread->published_at = date('Y-m-d H:i:s');
                $thread->updated_at = date('Y-m-d H:i:s');
                $this->threads->save($thread);

                $event = new ThreadPublishedEvent((int)$thread->id, (int)$thread->category_id, (int)$thread->user_id);
                $this->dispatcher?->dispatch($event);
                $threadsPublished++;
            }
        }

        if ($this->announcements !== null) {
            $allAnnouncements = $this->announcements->all();
            foreach ($allAnnouncements as $announcement) {
                if (!$announcement instanceof Announcement) {
                    continue;
                }

                if ($announcement->publication_status === 'scheduled') {
                    $publishAtTimestamp = !empty($announcement->publish_at) ? strtotime((string)$announcement->publish_at) : 0;
                    if ($publishAtTimestamp > 0 && $publishAtTimestamp <= $now) {
                        $announcement->publication_status = 'published';
                        $announcement->published_at = date('Y-m-d H:i:s');
                        $announcement->updated_at = date('Y-m-d H:i:s');
                        $announcement->is_active = 1;
                        $this->announcements->update((int)$announcement->id, [
                            'publication_status' => 'published',
                            'published_at' => date('Y-m-d H:i:s'),
                            'is_active' => 1,
                        ]);

                        $event = new AnnouncementPublishedEvent((int)$announcement->id, (string)$announcement->title);
                        $this->dispatcher?->dispatch($event);
                        $announcementsPublished++;
                    }
                }
            }
        }

        return [
            'threads_published' => $threadsPublished,
            'announcements_published' => $announcementsPublished,
        ];
    }
}
