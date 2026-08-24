<?php

declare(strict_types=1);

return [
    'home' => '/',
    'admin_dashboard' => '/admin',
    'admin_builder' => '/admin/tasarlayici/{slug}',
    'admin_theme_customize' => '/admin/temalar/ozellestir',
    'admin_ui_showcase' => '/admin/ui-vitrini',
    'admin_plugins' => '/admin/eklentiler',
    'admin_themes' => '/admin/temalar',
    'admin_languages' => '/admin/diller',
    'admin_categories' => '/admin/kategoriler',
    'admin_topics' => '/admin/konular',
    'admin_members' => '/admin/uyeler',
    'admin_roles' => '/admin/roller',
    'admin_contact' => '/admin/iletisim',
    'admin_social' => '/admin/sosyal-medya',
    'admin_private_messages' => '/admin/ozel-mesajlar',
    'admin_settings' => '/admin/ayarlar',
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
