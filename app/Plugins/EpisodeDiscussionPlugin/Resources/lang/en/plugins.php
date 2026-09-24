<?php

declare(strict_types=1);

return [
    'episode_discussion' => [
        'name' => 'Episode Discussions',
        'description' => 'Automated episode discussion thread creation with release schedule integration.',
        'author' => 'Forum Team',
        'episode' => 'Episode',
        'airing_today' => 'Airing Today',
        'no_upcoming' => 'No upcoming scheduled episodes.',
        'default_title_template' => '[Episode Discussion] {title} - Episode {episode}',
        'default_body_template' => 'Episode **{episode}** of **{title}** is now available! Share your thoughts, theories, and ratings in this discussion thread.',
        'settings_title' => 'Automated Discussion Settings',
        'bot_account' => 'Bot Account',
        'target_category' => 'Target Category',
        'delay_label' => 'Broadcast Delay (Minutes)',
    ],
];
