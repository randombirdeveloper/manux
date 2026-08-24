<?php

declare(strict_types=1);

return [
    'admin_prefix' => '/admin',
    'home' => '/',
    'dashboard' => '',
    'builder' => '/tasarlayici/{slug}',
    'themes_customize' => '/temalar/ozellestir',
    'ui_showcase' => '/ui-vitrini',
    'plugins' => '/eklentiler',
    'themes' => '/temalar',
    'languages' => '/diller',
    'categories' => '/kategoriler',
    'topics' => '/konular',
    'members' => '/uyeler',
    'roles' => '/roller',
    'contact' => '/iletisim',
    'social' => '/sosyal-medya',
    'private_messages' => '/ozel-mesajlar',
    'settings' => '/ayarlar',
    'thread_show' => '/konu/{id}',
    'category_show' => '/kategori/{slug}',
    'user_profile' => '/kullanici/{id}',
    'login' => '/giris',
    'register' => '/kayit',
    'healthz' => '/healthz',
    'readyz' => '/readyz',
    'metrics' => '/metrics',
    'graphql' => '/graphql',
    'static_themes' => '/themes/{path:.*}',
    'static_assets' => '/assets/{path:.*}',
];
