<?php

declare(strict_types=1);

$emptyKey = match ($blockKey ?? '') {
    'recent_topics' => 'plugins.forum_overview.empty.no_topics',
    'recent_replies' => 'plugins.forum_overview.empty.no_replies',
    'most_replied_topics' => 'plugins.forum_overview.empty.no_popular_topics',
    'most_viewed_topics' => 'plugins.forum_overview.empty.no_viewed_topics',
    'online_members' => 'plugins.forum_overview.empty.no_online_members',
    'new_members' => 'plugins.forum_overview.empty.no_new_members',
    'top_posters' => 'plugins.forum_overview.empty.no_posters',
    'highest_reputation_members' => 'plugins.forum_overview.empty.no_reputation_members',
    default => 'plugins.forum_overview.empty.no_topics',
};
?>
<div class="overview-empty">
    <div class="overview-empty__icon">
        <i class="fa-solid fa-inbox"></i>
    </div>
    <p>
        <?= htmlspecialchars(__($emptyKey, [], $locale ?? (function_exists('current_locale') ? current_locale() : 'tr'))) ?>
    </p>
</div>
