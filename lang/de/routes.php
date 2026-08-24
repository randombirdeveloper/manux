<?php

declare(strict_types=1);

return [
    'home' => '/',
    'admin_dashboard' => '/admin',
    'admin_builder' => '/admin/baukasten/{slug}',
    'admin_theme_customize' => '/admin/themen/anpassen',
    'admin_ui_showcase' => '/admin/ui-showcase',
    'admin_plugins' => '/admin/plugins',
    'admin_themes' => '/admin/themen',
    'admin_languages' => '/admin/sprachen',
    'admin_categories' => '/admin/kategorien',
    'admin_topics' => '/admin/themen-liste',
    'admin_members' => '/admin/mitglieder',
    'admin_roles' => '/admin/rollen',
    'admin_contact' => '/admin/kontakt',
    'admin_social' => '/admin/soziale-medien',
    'admin_private_messages' => '/admin/private-nachrichten',
    'admin_settings' => '/admin/einstellungen',
    'thread_show' => '/thema/{id}',
    'category_show' => '/kategorie/{slug}',
    'user_profile' => '/benutzer/{id}',
    'login' => '/anmelden',
    'register' => '/registrieren',
    'healthz' => '/healthz',
    'readyz' => '/readyz',
    'metrics' => '/metrics',
    'graphql' => '/graphql',
    'static_themes' => '/themes/{path:.*}',
    'static_assets' => '/assets/{path:.*}',
];
