<?php

declare(strict_types=1);

return [
    'admin.blog.overview' => [
        'name' => 'admin.blog.overview',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'overview',
        ],
        'methods' => ['GET'],
        'slug' => '/plugins/blog',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.manage_settings',
        'plugin' => 'blog',
    ],
    'admin.blog.posts' => [
        'name' => 'admin.blog.posts',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'posts',
        ],
        'methods' => ['GET'],
        'slug' => '/plugins/blog/posts',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.edit_any',
        'plugin' => 'blog',
    ],
    'admin.blog.review' => [
        'name' => 'admin.blog.review',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'review',
        ],
        'methods' => ['GET'],
        'slug' => '/plugins/blog/review/{post_id}/{rev_id}',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.publish',
        'plugin' => 'blog',
    ],
    'admin.blog.review.approve' => [
        'name' => 'admin.blog.review.approve',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'approveRevision',
        ],
        'methods' => ['POST'],
        'slug' => '/plugins/blog/review/approve',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.publish',
        'plugin' => 'blog',
    ],
    'admin.blog.review.reject' => [
        'name' => 'admin.blog.review.reject',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'rejectRevision',
        ],
        'methods' => ['POST'],
        'slug' => '/plugins/blog/review/reject',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.publish',
        'plugin' => 'blog',
    ],
    'admin.blog.categories' => [
        'name' => 'admin.blog.categories',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'categories',
        ],
        'methods' => ['GET'],
        'slug' => '/plugins/blog/categories',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.manage_categories',
        'plugin' => 'blog',
    ],
    'admin.blog.categories.save' => [
        'name' => 'admin.blog.categories.save',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'saveCategory',
        ],
        'methods' => ['POST'],
        'slug' => '/plugins/blog/categories',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.manage_categories',
        'plugin' => 'blog',
    ],
    'admin.blog.categories.delete' => [
        'name' => 'admin.blog.categories.delete',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'deleteCategory',
        ],
        'methods' => ['DELETE'],
        'slug' => '/plugins/blog/categories/delete',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.manage_categories',
        'plugin' => 'blog',
    ],
    'admin.blog.tags' => [
        'name' => 'admin.blog.tags',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'tags',
        ],
        'methods' => ['GET'],
        'slug' => '/plugins/blog/tags',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.manage_tags',
        'plugin' => 'blog',
    ],
    'admin.blog.tags.save' => [
        'name' => 'admin.blog.tags.save',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'saveTag',
        ],
        'methods' => ['POST'],
        'slug' => '/plugins/blog/tags',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.manage_tags',
        'plugin' => 'blog',
    ],
    'admin.blog.tags.delete' => [
        'name' => 'admin.blog.tags.delete',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'deleteTag',
        ],
        'methods' => ['DELETE'],
        'slug' => '/plugins/blog/tags/delete',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.manage_tags',
        'plugin' => 'blog',
    ],
    'admin.blog.comments' => [
        'name' => 'admin.blog.comments',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'comments',
        ],
        'methods' => ['GET'],
        'slug' => '/plugins/blog/comments',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.moderate_comments',
        'plugin' => 'blog',
    ],
    'admin.blog.comments.moderate' => [
        'name' => 'admin.blog.comments.moderate',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'moderateComment',
        ],
        'methods' => ['POST'],
        'slug' => '/plugins/blog/comments/moderate',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.moderate_comments',
        'plugin' => 'blog',
    ],
    'admin.blog.settings' => [
        'name' => 'admin.blog.settings',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'settings',
        ],
        'methods' => ['GET'],
        'slug' => '/plugins/blog/settings',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.manage_settings',
        'plugin' => 'blog',
    ],
    'admin.blog.settings.save' => [
        'name' => 'admin.blog.settings.save',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\AdminBlogController',
            'saveSettings',
        ],
        'methods' => ['POST'],
        'slug' => '/plugins/blog/settings',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'blog.manage_settings',
        'plugin' => 'blog',
    ],
];
