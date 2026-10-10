<?php

declare(strict_types=1);

return [
    'blog.index' => [
        'name' => 'blog.index',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogPublicController',
            'index',
        ],
        'methods' => ['GET'],
        'slug' => '/blog',
        'path' => '/blog',
        'middlewares' => [],
        'plugin' => 'blog',
    ],
    'blog.show' => [
        'name' => 'blog.show',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogPublicController',
            'show',
        ],
        'methods' => ['GET'],
        'slug' => '/blog/yazi/{slug}',
        'path' => '/blog/yazi/{slug}',
        'middlewares' => [],
        'plugin' => 'blog',
    ],
    'blog.category' => [
        'name' => 'blog.category',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogPublicController',
            'category',
        ],
        'methods' => ['GET'],
        'slug' => '/blog/kategori/{slug}',
        'path' => '/blog/kategori/{slug}',
        'middlewares' => [],
        'plugin' => 'blog',
    ],
    'blog.tag' => [
        'name' => 'blog.tag',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogPublicController',
            'tag',
        ],
        'methods' => ['GET'],
        'slug' => '/blog/etiket/{slug}',
        'path' => '/blog/etiket/{slug}',
        'middlewares' => [],
        'plugin' => 'blog',
    ],
    'blog.author' => [
        'name' => 'blog.author',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogPublicController',
            'author',
        ],
        'methods' => ['GET'],
        'slug' => '/blog/yazar/{id}',
        'path' => '/blog/yazar/{id}',
        'middlewares' => [],
        'plugin' => 'blog',
    ],
    'blog.media' => [
        'name' => 'blog.media',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogPublicController',
            'streamMedia',
        ],
        'methods' => ['GET'],
        'slug' => '/blog/media/{id}',
        'path' => '/blog/media/{id}',
        'middlewares' => [],
        'plugin' => 'blog',
    ],
    'blog.author.my_posts' => [
        'name' => 'blog.author.my_posts',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogAuthorController',
            'myPosts',
        ],
        'methods' => ['GET'],
        'slug' => '/blog/yazilarim',
        'path' => '/blog/yazilarim',
        'middlewares' => [
            'App\\Http\\Middlewares\\WebAuthMiddleware',
        ],
        'plugin' => 'blog',
    ],
    'blog.author.create' => [
        'name' => 'blog.author.create',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogAuthorController',
            'create',
        ],
        'methods' => ['GET'],
        'slug' => '/blog/yeni',
        'path' => '/blog/yeni',
        'middlewares' => [
            'App\\Http\\Middlewares\\WebAuthMiddleware',
        ],
        'plugin' => 'blog',
    ],
    'blog.author.edit' => [
        'name' => 'blog.author.edit',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogAuthorController',
            'edit',
        ],
        'methods' => ['GET'],
        'slug' => '/blog/duzenle/{id}',
        'path' => '/blog/duzenle/{id}',
        'middlewares' => [
            'App\\Http\\Middlewares\\WebAuthMiddleware',
        ],
        'plugin' => 'blog',
    ],
    'blog.author.save' => [
        'name' => 'blog.author.save',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogAuthorController',
            'save',
        ],
        'methods' => ['POST'],
        'slug' => '/blog/kaydet',
        'path' => '/blog/kaydet',
        'middlewares' => [
            'App\\Http\\Middlewares\\WebAuthMiddleware',
        ],
        'plugin' => 'blog',
    ],
    'blog.author.submit' => [
        'name' => 'blog.author.submit',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogAuthorController',
            'submit',
        ],
        'methods' => ['POST'],
        'slug' => '/blog/onaya-gonder/{id}',
        'path' => '/blog/onaya-gonder/{id}',
        'middlewares' => [
            'App\\Http\\Middlewares\\WebAuthMiddleware',
        ],
        'plugin' => 'blog',
    ],
];
