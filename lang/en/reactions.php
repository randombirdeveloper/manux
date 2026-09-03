<?php

declare(strict_types=1);

return [
    'title' => 'Reactions',
    'types' => [
        'like' => 'Like',
        'love' => 'Love',
        'insightful' => 'Insightful',
        'funny' => 'Funny',
        'celebrate' => 'Celebrate',
        'support' => 'Support',
    ],
    'messages' => [
        'added' => 'Reaction added successfully.',
        'removed' => 'Reaction removed successfully.',
    ],
    'errors' => [
        'invalid_type' => 'The selected reaction type is invalid.',
        'disabled' => 'Post reactions are currently disabled.',
        'failed' => 'Could not process reaction.',
    ],
];
