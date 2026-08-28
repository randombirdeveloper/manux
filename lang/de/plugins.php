<?php

declare(strict_types=1);

return [
    'honeypot' => [
        'name' => 'Honeypot-Authentifizierungsmonitor',
        'author' => 'Manux Sicherheitslabor',
    ],
    'social_media' => [
        'name' => 'Social-Media-Links-Plugin',
        'description' => 'Dynamische Social-Media-Integration mit sicherem Plattform-Enum und Theme-Hooks.',
        'author' => 'Forum Core Team',
        'widget_title' => 'Folgen Sie uns',
    ],
    'two_factor' => [
        'name' => 'Zwei-Faktor-Authentifizierung (2FA)',
        'author' => 'Sicherheitslabor',
        'description' => 'Isolierte 2FA TOTP-Authentifizierung und Notfall-Wiederherstellungscodes.',
        'setup_title' => '2FA-Einrichtung',
        'setup_subtitle' => 'Sichern Sie Ihr Konto mit Google Authenticator oder einer kompatiblen App.',
        'secret_key' => 'Geheimschlüssel',
        'recovery_codes' => 'Notfall-Wiederherstellungscodes',
        'recovery_codes_warning' => 'Bewahren Sie diese Codes sicher in einem Passwort-Manager auf.',
        'enter_code' => '6-stelligen Code eingeben',
        'confirm_and_activate' => 'Bestätigen und Aktivieren',
        'invalid_code' => 'Der Bestätigungscode ist ungültig oder abgelaufen.',
        'enabled_success' => 'Zwei-Faktor-Authentifizierung wurde erfolgreich aktiviert!',
        'disabled_success' => 'Zwei-Faktor-Authentifizierung wurde deaktiviert.',
    ],
    'thread_seo' => [
        'name' => 'Themen-SEO & Meta-Tags',
        'author' => 'SEO-Team',
        'description' => 'Optimiert automatisch Suchmaschinen-Metadaten für Forenthemen.',
        'section_title' => 'Suchmaschinenoptimierung (SEO)',
        'meta_title' => 'SEO-Titel',
        'meta_description' => 'SEO-Beschreibung',
        'meta_keywords' => 'SEO-Schlüsselwörter',
    ],
    'site_seo' => [
        'name' => 'Globales Website-SEO & OpenGraph',
        'author' => 'SEO-Team',
        'description' => 'Webseitenweite Metadaten, OpenGraph-Tags, Twitter-Karten und JSON-LD-Schema.',
        'admin_title' => 'Website-SEO-Verwaltung',
        'admin_subtitle' => 'Konfigurieren Sie OpenGraph, Twitter-Karten, Robots und strukturierte JSON-LD-Daten.',
        'meta_title' => 'Standard-Metatitel',
        'meta_description' => 'Standard-Metabeschreibung',
        'meta_keywords' => 'Standard-Schlüsselwörter',
        'canonical_url' => 'Kanonische URL',
        'og_section' => 'OpenGraph & Social Sharing',
        'og_title' => 'OpenGraph-Titel',
        'og_description' => 'OpenGraph-Beschreibung',
        'og_image' => 'OpenGraph-Bild-URL',
        'structured_data' => 'Strukturierte Daten (JSON-LD)',
        'updated_success' => 'Website-SEO-Einstellungen wurden erfolgreich aktualisiert.',
    ],
];
