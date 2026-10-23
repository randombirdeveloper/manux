<?php

declare(strict_types=1);

return  [
  'badges' =>
   [
    'pioneer' =>
     [
      'description' => 'Abzeichen für frühe Mitwirkende',
      'name' => 'Pionier',
    ],
  ],
  'categories' =>
   [
    'general' =>
     [
      'description' => 'Diskussionen der Gemeinschaft',
      'name' => 'Allgemeine Diskussion',
    ],
  ],
  'errors' =>
   [
    'admin_password_required' => 'ADMIN_INITIAL_PASSWORD ist für das erste Seeding erforderlich.',
    'admin_role_missing' => 'Die anfängliche Administratorrolle fehlt.',
  ],
  'permissions' =>
   [
    'admin_access' => 'Administration aufrufen',
    'admin_builder' => 'Seitenerstellung verwalten',
    'admin_categories' => 'Kategorien verwalten',
    'admin_contact' => 'Kontaktinformationen verwalten',
    'admin_languages' => 'Sprachen verwalten',
    'admin_members' => 'Mitglieder verwalten',
    'admin_plugins' => 'Plugins verwalten',
    'admin_private_messages' => 'Private Nachrichten verwalten',
    'admin_roles' => 'Rollen verwalten',
    'admin_settings' => 'Einstellungen verwalten',
    'admin_social' => 'Soziale Links verwalten',
    'admin_themes' => 'Themes verwalten',
    'admin_topics' => 'Themen verwalten',
    'category_create' => 'Kategorien erstellen',
    'category_delete' => 'Kategorien löschen',
    'category_edit' => 'Kategorien bearbeiten',
    'category_view' => 'Kategorien anzeigen',
    'language_edit' => 'Sprachen bearbeiten',
    'language_view' => 'Sprachen anzeigen',
    'member_create' => 'Mitglieder erstellen',
    'member_delete' => 'Mitglieder löschen oder sperren',
    'member_edit' => 'Mitglieder bearbeiten',
    'member_edit_role' => 'Mitgliederrollen ändern',
    'member_view' => 'Mitglieder anzeigen',
    'moderation_act' => 'Moderationsmeldungen bearbeiten',
    'moderation_view' => 'Moderationswarteschlange anzeigen',
    'plugin_manage' => 'Plugins verwalten',
    'plugin_view' => 'Plugins anzeigen',
    'pm_send' => 'Private Nachrichten senden',
    'pm_view_all' => 'Private Nachrichten prüfen',
    'post_create' => 'Beiträge erstellen',
    'post_delete' => 'Eigene Beiträge löschen',
    'post_delete_any' => 'Alle Beiträge löschen',
    'post_edit' => 'Eigene Beiträge bearbeiten',
    'post_edit_any' => 'Alle Beiträge bearbeiten',
    'post_view' => 'Beiträge anzeigen',
    'role_create' => 'Rollen erstellen',
    'role_delete' => 'Rollen löschen',
    'role_edit' => 'Rollen bearbeiten',
    'role_view' => 'Rollen anzeigen',
    'settings_edit' => 'Einstellungen bearbeiten',
    'settings_view' => 'Einstellungen anzeigen',
    'system_admin_access' => 'Auf den Administrationsbereich zugreifen',
    'system_backups' => 'Sicherungen verwalten',
    'system_logs' => 'Auditprotokolle anzeigen',
    'theme_customize' => 'Themes anpassen',
    'theme_install' => 'Themes installieren',
    'theme_pagebuilder_publish' => 'Page-Builder-Layouts veröffentlichen',
    'theme_pagebuilder_use' => 'Page Builder verwenden',
    'theme_view' => 'Themes anzeigen',
    'thread_create' => 'Themen erstellen',
    'thread_delete' => 'Eigene Themen löschen',
    'thread_delete_any' => 'Alle Themen löschen',
    'thread_edit' => 'Eigene Themen bearbeiten',
    'thread_edit_any' => 'Alle Themen bearbeiten',
    'thread_lock' => 'Themen sperren',
    'thread_pin' => 'Themen anheften',
    'thread_view' => 'Themen anzeigen',
  ],
  'quests' =>
   [
    'reply' =>
     [
      'description' => 'Schreibe heute 3 Antworten in Diskussionen',
      'name' => '3 Antworten schreiben',
    ],
    'thread' =>
     [
      'description' => 'Starte heute ein neues Diskussionsthema',
      'name' => 'Thema erstellen',
    ],
    'vote' =>
     [
      'description' => 'Gib 5 Bewertungen für Community-Inhalte ab',
      'name' => '5 Stimmen abgeben',
    ],
  ],
  'roles' =>
   [
    'administrator' =>
     [
      'description' => 'Systemverwaltung und Moderation',
      'name' => 'Administrator',
    ],
    'banned' =>
     [
      'description' => 'Konto ohne Veröffentlichungsrechte',
      'name' => 'Gesperrt',
    ],
    'guest' =>
     [
      'description' => 'Nicht authentifizierter Besucher',
      'name' => 'Gast',
    ],
    'member' =>
     [
      'description' => 'Standardmäßige Forenmitgliedschaft',
      'name' => 'Mitglied',
    ],
    'moderator' =>
     [
      'description' => 'Moderation von Inhalten und Kategorien',
      'name' => 'Moderator',
    ],
    'super_admin' =>
     [
      'description' => 'Uneingeschränkte Systemverwaltung',
      'name' => 'Superadministrator',
    ],
    'vip' =>
     [
      'description' => 'Unterstützermitgliedschaft mit besonderen Privilegien',
      'name' => 'VIP-Mitglied',
    ],
  ],
  'shop' =>
   [
    'colored_username' => 'Farbiger Benutzername',
    'hide_ads' => 'Werbung ausblenden',
    'profile_frame' => 'Profilrahmen',
    'special_badge' => 'Besonderes Abzeichen',
  ],
  'tags' =>
   [
    'general' =>
     [
      'name' => 'Allgemein',
    ],
  ],
];
