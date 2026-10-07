<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Enums;

enum OverviewBlock: string
{
    case RecentTopics = 'recent_topics';
    case ActiveTopics = 'active_topics';
    case RecentReplies = 'recent_replies';
    case MostRepliedTopics = 'most_replied_topics';
    case MostViewedTopics = 'most_viewed_topics';
    case UnansweredTopics = 'unanswered_topics';
    case OnlineMembers = 'online_members';
    case NewMembers = 'new_members';
    case TopPosters = 'top_posters';
    case HighestReputationMembers = 'highest_reputation_members';
    case ForumTotals = 'forum_totals';

    public function labelKey(): string
    {
        return 'plugins.forum_overview.blocks.' . $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::RecentTopics => 'fa-comments',
            self::ActiveTopics => 'fa-bolt',
            self::RecentReplies => 'fa-reply',
            self::MostRepliedTopics => 'fa-fire',
            self::MostViewedTopics => 'fa-eye',
            self::UnansweredTopics => 'fa-circle-question',
            self::OnlineMembers => 'fa-users',
            self::NewMembers => 'fa-user-plus',
            self::TopPosters => 'fa-pen-to-square',
            self::HighestReputationMembers => 'fa-award',
            self::ForumTotals => 'fa-chart-pie',
        };
    }

    public function defaultColumn(): string
    {
        return match ($this) {
            self::RecentTopics,
            self::ActiveTopics,
            self::RecentReplies,
            self::MostRepliedTopics,
            self::MostViewedTopics,
            self::UnansweredTopics => 'left',
            self::OnlineMembers,
            self::NewMembers,
            self::TopPosters,
            self::HighestReputationMembers,
            self::ForumTotals => 'right',
        };
    }

    public static function allValues(): array
    {
        return array_map(static fn (self $b): string => $b->value, self::cases());
    }
}
