<?php

declare(strict_types=1);

return [
    'alert_default_message' => 'Warnmeldung',
    'hero' => [
        'name' => 'Hero-Banner',
        'title' => 'Willkommen bei ' . (defined('APP_NAME') ? APP_NAME : 'Manux'),
        'subtitle' => 'Moderne, skalierbare, ereignisgesteuerte Community-Plattform',
        'cta_primary' => 'Diskussionen durchsuchen',
        'cta_secondary' => 'Community beitreten',
    ],
    'card' => [
        'name' => 'Inhaltskarte',
        'title' => 'Karten-Titel',
        'content' => 'Karten-Beschreibungstext kommt hierhin.',
    ],
    'navbar' => [
        'name' => 'Navigationsleiste',
        'brand' => (defined('APP_NAME') ? APP_NAME : 'Manux'),
        'home' => 'Startseite',
        'threads' => 'Diskussionen',
        'categories' => 'Kategorien',
        'members' => 'Mitglieder',
        'login' => 'Anmelden',
        'register' => 'Registrieren',
    ],
    'footer' => [
        'name' => 'Fußzeile',
        'copyright' => 'Alle Rechte vorbehalten.',
        'about' => 'Über uns',
        'privacy' => 'Datenschutz',
        'terms' => 'Nutzungsbedingungen',
    ],
    'sidebar' => [
        'name' => 'Seitenleiste',
    ],
    'seo' => [
        'name' => 'SEO Meta-Injektor',
        'meta_description' => (defined('APP_NAME') ? APP_NAME : 'Manux') . ' Plattform',
    ],
    'form' => [
        'input_label' => 'Eingabefeld',
        'submit_button' => 'Formular absenden',
    ],
    'forum' => [
        'thread_list' => 'Diskussionsliste',
        'thread_card' => 'Diskussionskarte',
        'post' => 'Forum-Beitrag',
        'categories' => 'Kategorienliste',
        'user_profile' => 'Benutzerprofilkarte',
        'recent_activity' => 'Letzte Aktivitäten',
        'online_users' => 'Online-Mitglieder',
        'tag_cloud' => 'Beliebte Tags',
        'leaderboard' => 'Bestenliste',
        'poll' => 'Community-Umfrage',
        'search_box' => 'Forum durchsuchen',
        'new_thread_form' => 'Neue Diskussion',
        'no_threads' => 'Keine Diskussionen in diesem Bereich gefunden.',
        'replies' => 'Antworten',
        'views' => 'Aufrufe',
        'author' => 'Autor',
        'created_at' => 'Erstellt',
    ],
];
