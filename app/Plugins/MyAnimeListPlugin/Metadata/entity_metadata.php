<?php

declare(strict_types=1);

return [
    'App\\Plugins\\MyAnimeListPlugin\\Entities\\MalProfile' => [
        "table" => 'mal_user_profiles',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'mal_username' => [
                'name' => 'mal_username',
                'type' => 'string',
                'nullable' => false,
            ],
            'anime_count' => [
                'name' => 'anime_count',
                'type' => 'int',
                'nullable' => false,
            ],
            'manga_count' => [
                'name' => 'manga_count',
                'type' => 'int',
                'nullable' => false,
            ],
            'mean_score' => [
                'name' => 'mean_score',
                'type' => 'float',
                'nullable' => false,
            ],
            'days_watched' => [
                'name' => 'days_watched',
                'type' => 'float',
                'nullable' => false,
            ],
            'stats_json' => [
                'name' => 'stats_json',
                'type' => 'string',
                'nullable' => true,
            ],
            'favorites_json' => [
                'name' => 'favorites_json',
                'type' => 'string',
                'nullable' => true,
            ],
            'last_synced_at' => [
                'name' => 'last_synced_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
];
