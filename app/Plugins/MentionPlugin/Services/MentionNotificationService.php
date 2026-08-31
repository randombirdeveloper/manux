<?php

declare(strict_types=1);

namespace App\Plugins\MentionPlugin\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\User;
use App\Moderation\MentionParser;
use App\Notifications\NotificationManager;

final class MentionNotificationService
{
    private ?EntityStoreInterface $em;
    private MentionParser $parser;
    private NotificationManager $notifier;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?MentionParser $parser = null,
        ?NotificationManager $notifier = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->parser = $parser ?? new MentionParser();
        $this->notifier = $notifier ?? new NotificationManager($this->em);
    }

    public function processMentions(string $content, int $authorId, string $contextType = 'post', ?int $contextId = null): array
    {
        $usernames = $this->parser->parse($content);
        if (empty($usernames) || $this->em === null) {
            return [];
        }

        $notifiedUserIds = [];
        foreach ($usernames as $username) {
            $user = $this->em->findOneBy(User::class, ['username' => $username]);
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
            return "<a href='/user/{$username}' class='mention-tag font-semibold text-brand-400 hover:text-brand-300 hover:underline'>@{$username}</a>";
        }, $content) ?? $content;
    }
}
