<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Entities\NotificationEntity;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\I18n\Translator;
use App\Domain\Repositories\UserFollowRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;

class FollowerNotificationService
{
    private UserFollowRepositoryInterface $follows;
    private UserRepositoryInterface $users;
    private ThreadRepositoryInterface $threads;
    private NotificationRepositoryInterface $notifications;
    private Translator $translator;

    public function __construct(
        ?UserFollowRepositoryInterface $follows = null,
        ?UserRepositoryInterface $users = null,
        ?ThreadRepositoryInterface $threads = null,
        ?NotificationRepositoryInterface $notifications = null,
        ?Translator $translator = null
    ) {
        $this->follows = $follows ?? app(UserFollowRepositoryInterface::class);
        $this->users = $users ?? app(UserRepositoryInterface::class);
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
        $this->notifications = $notifications ?? app(NotificationRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function notifyFollowersAboutPost(int $authorId, int $threadId, int $postId): void
    {
        if ($authorId <= 0) {
            return;
        }

        $author = $this->users->find($authorId);
        if (!$author instanceof User) {
            return;
        }

        $thread = $this->threads->find($threadId);
        $threadTitle = $thread instanceof Thread ? $thread->title : '';

        $followerIds = $this->follows->getFollowerIds($authorId);
        if (empty($followerIds)) {
            return;
        }

        $title = $this->translator->trans('messages.notification_new_post_followed_title');
        $text = $this->translator->trans('messages.notification_new_post_followed_text', [
            'username' => $author->username,
            'title' => $threadTitle,
        ]);

        foreach ($followerIds as $followerId) {
            if ($followerId === $authorId) {
                continue;
            }

            $notification = new NotificationEntity();
            $notification->user_id = $followerId;
            $notification->type = 'new_post_from_followed';
            $notification->data = (string)json_encode([
                'source_type' => 'follow',
                'title' => $title,
                'message' => $text,
                'icon' => 'fa-bell',
                'color' => 'text-primary-400',
                'bg' => 'bg-primary-500/15',
                'thread_id' => $threadId,
                'post_id' => $postId,
                'user_id' => $authorId,
            ], JSON_UNESCAPED_UNICODE);

            $this->notifications->save($notification);
        }
    }

    public function notifyFollowersAboutThread(int $authorId, int $threadId, string $threadTitle): void
    {
        if ($authorId <= 0) {
            return;
        }

        $author = $this->users->find($authorId);
        if (!$author instanceof User) {
            return;
        }

        $followerIds = $this->follows->getFollowerIds($authorId);
        if (empty($followerIds)) {
            return;
        }

        $title = $this->translator->trans('messages.notification_new_thread_followed_title');
        $text = $this->translator->trans('messages.notification_new_thread_followed_text', [
            'username' => $author->username,
            'title' => $threadTitle,
        ]);

        foreach ($followerIds as $followerId) {
            if ($followerId === $authorId) {
                continue;
            }

            $notification = new NotificationEntity();
            $notification->user_id = $followerId;
            $notification->type = 'new_thread_from_followed';
            $notification->data = (string)json_encode([
                'source_type' => 'follow',
                'title' => $title,
                'message' => $text,
                'icon' => 'fa-bell',
                'color' => 'text-primary-400',
                'bg' => 'bg-primary-500/15',
                'thread_id' => $threadId,
                'user_id' => $authorId,
            ], JSON_UNESCAPED_UNICODE);

            $this->notifications->save($notification);
        }
    }
}
