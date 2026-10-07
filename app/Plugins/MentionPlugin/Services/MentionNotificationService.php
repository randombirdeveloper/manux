<?php

declare(strict_types=1);

namespace App\Plugins\MentionPlugin\Services;

use App\Domain\Entities\User;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Moderation\MentionParser;
use App\Notifications\NotificationManager;

final class MentionNotificationService
{
    private readonly UserRepositoryInterface $users;
    private readonly MentionParser $parser;
    private readonly NotificationManager $notifier;

    public function __construct(
        ?UserRepositoryInterface $users = null,
        ?MentionParser $parser = null,
        ?NotificationManager $notifier = null
    ) {
        if ($users !== null) {
            $this->users = $users;
        } elseif (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
            $this->users = app(UserRepositoryInterface::class);
        } elseif (function_exists('app') && app()->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)) {
            $this->users = app(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class);
        } else {
            $this->users = new class () implements UserRepositoryInterface {
                public function find(int $id): ?User
                {
                    return null;
                }
                public function findAll(): array
                {
                    return [];
                }
                public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
                {
                    return [];
                }
                public function findOneBy(array $criteria): ?User
                {
                    return null;
                }
                public function count(array $criteria = []): int
                {
                    return 0;
                }
                public function save(object $user): void
                {
                }
                public function delete(object $user): void
                {
                }
                public function findByUsername(string $username): ?User
                {
                    return null;
                }
                public function findByEmail(string $email): ?User
                {
                    return null;
                }
            };
        }
        $this->parser = $parser ?? new MentionParser();
        $this->notifier = $notifier ?? (function_exists('app') && app()->has(NotificationManager::class) ? app(NotificationManager::class) : new NotificationManager());
    }

    public function processMentions(string $content, int $authorId, string $contextType = 'post', ?int $contextId = null): array
    {
        $usernames = $this->parser->parse($content);
        if (empty($usernames)) {
            return [];
        }

        $notifiedUserIds = [];
        foreach ($usernames as $username) {
            $user = $this->users->findByUsername($username);
            if ($user instanceof User && $user->id !== null && $user->id !== $authorId) {
                $this->notifier->notifyUser($user->id, 'mention', [
                    'source_type' => 'user',
                    'author_id' => $authorId,
                    'context_type' => $contextType,
                    'context_id' => $contextId,
                    'message' => __('plugins.mention.mentioned_notification', ['author' => (string)$authorId]),
                ]);
                $notifiedUserIds[] = $user->id;
            }
        }

        return $notifiedUserIds;
    }

    public function renderMentions(string $content): string
    {
        return preg_replace_callback('/(?<!\w)@([a-zA-Z0-9_]{3,30})/', function ($matches) {
            $username = htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8');
            $user = $this->users->findByUsername($matches[1]);
            if ($user instanceof User && $user->id !== null) {
                $targetUrl = function_exists('route_path')
                    ? route_path('user.profile', ['username' => $user->username, 'id' => (string)$user->id])
                    : (function_exists('route') ? route('user.profile', ['username' => $user->username, 'id' => (string)$user->id]) : "/user/{$user->username}-{$user->id}");
            } else {
                $targetUrl = function_exists('route_path')
                    ? route_path('user.profile', ['username' => $username, 'id' => '0'])
                    : (function_exists('route') ? route('user.profile', ['username' => $username, 'id' => '0']) : "/user/{$username}");
            }
            return "<a href='{$targetUrl}' class='mention-tag font-semibold text-brand-400 hover:text-brand-300 hover:underline'>@{$username}</a>";
        }, $content) ?? $content;
    }
}
