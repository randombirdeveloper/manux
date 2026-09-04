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
<div class="flex flex-col items-center justify-center text-center p-6 rounded-xl bg-dark-bg/40 border border-white/5 space-y-2">
    <div class="w-10 h-10 rounded-full bg-white/5 text-dark-muted flex items-center justify-center text-sm border border-white/5">
        <i class="fa-solid fa-inbox"></i>
    </div>
    <p class="text-xs text-dark-muted m-0">
        <?= htmlspecialchars(__($emptyKey)) ?>
    </p>
</div>
