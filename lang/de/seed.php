<?php

declare(strict_types=1);

return array (
  'roles' => 
  array (
    'super_admin' => 
    array (
      'name' => 'Superadministrator',
      'description' => 'Uneingeschränkte Systemverwaltung',
    ),
    'administrator' => 
    array (
      'name' => 'Administrator',
      'description' => 'Systemverwaltung und Moderation',
    ),
    'moderator' => 
    array (
      'name' => 'Moderator',
      'description' => 'Moderation von Inhalten und Kategorien',
    ),
    'member' => 
    array (
      'name' => 'Mitglied',
      'description' => 'Standardmäßige Forenmitgliedschaft',
    ),
    'banned' => 
    array (
      'name' => 'Gesperrt',
      'description' => 'Konto ohne Veröffentlichungsrechte',
    ),
    'guest' => 
    array (
      'name' => 'Gast',
      'description' => 'Nicht authentifizierter Besucher',
    ),
  ),
  'categories' => 
  array (
    'general' => 
    array (
      'name' => 'Allgemeine Diskussion',
      'description' => 'Diskussionen der Gemeinschaft',
    ),
  ),
  'tags' => 
  array (
    'general' => 
    array (
      'name' => 'Allgemein',
    ),
  ),
  'badges' => 
  array (
    'pioneer' => 
    array (
      'name' => 'Pionier',
      'description' => 'Abzeichen für frühe Mitwirkende',
    ),
  ),
  'errors' => 
  array (
    'admin_role_missing' => 'Die anfängliche Administratorrolle fehlt.',
    'admin_password_required' => 'ADMIN_INITIAL_PASSWORD ist für das erste Seeding erforderlich.',
  ),
  'permissions' => 
  array (
    'thread_view' => 'Themen anzeigen',
    'thread_create' => 'Themen erstellen',
    'thread_edit' => 'Eigene Themen bearbeiten',
    'thread_edit_any' => 'Alle Themen bearbeiten',
    'thread_delete' => 'Eigene Themen löschen',
    'thread_delete_any' => 'Alle Themen löschen',
    'thread_lock' => 'Themen sperren',
    'thread_pin' => 'Themen anheften',
    'post_view' => 'Beiträge anzeigen',
    'post_create' => 'Beiträge erstellen',
    'post_edit' => 'Eigene Beiträge bearbeiten',
    'post_edit_any' => 'Alle Beiträge bearbeiten',
    'post_delete' => 'Eigene Beiträge löschen',
    'post_delete_any' => 'Alle Beiträge löschen',
    'category_view' => 'Kategorien anzeigen',
    'category_create' => 'Kategorien erstellen',
    'category_edit' => 'Kategorien bearbeiten',
    'category_delete' => 'Kategorien löschen',
    'member_view' => 'Mitglieder anzeigen',
    'member_create' => 'Mitglieder erstellen',
    'member_edit' => 'Mitglieder bearbeiten',
    'member_delete' => 'Mitglieder löschen oder sperren',
    'member_edit_role' => 'Mitgliederrollen ändern',
    'role_view' => 'Rollen anzeigen',
    'role_create' => 'Rollen erstellen',
    'role_edit' => 'Rollen bearbeiten',
    'role_delete' => 'Rollen löschen',
    'theme_view' => 'Themes anzeigen',
    'theme_customize' => 'Themes anpassen',
    'theme_install' => 'Themes installieren',
    'plugin_view' => 'Plugins anzeigen',
    'plugin_manage' => 'Plugins verwalten',
    'language_view' => 'Sprachen anzeigen',
    'language_edit' => 'Sprachen bearbeiten',
    'pm_send' => 'Private Nachrichten senden',
    'pm_view_all' => 'Private Nachrichten prüfen',
    'moderation_view' => 'Moderationswarteschlange anzeigen',
    'moderation_act' => 'Moderationsmeldungen bearbeiten',
    'settings_view' => 'Einstellungen anzeigen',
    'settings_edit' => 'Einstellungen bearbeiten',
    'system_logs' => 'Auditprotokolle anzeigen',
    'system_backups' => 'Sicherungen verwalten',
    'admin_access' => 'Administration aufrufen',
    'admin_builder' => 'Seitenerstellung verwalten',
    'admin_themes' => 'Themes verwalten',
    'admin_plugins' => 'Plugins verwalten',
    'admin_languages' => 'Sprachen verwalten',
    'admin_categories' => 'Kategorien verwalten',
    'admin_topics' => 'Themen verwalten',
    'admin_members' => 'Mitglieder verwalten',
    'admin_roles' => 'Rollen verwalten',
    'admin_contact' => 'Kontaktinformationen verwalten',
    'admin_social' => 'Soziale Links verwalten',
    'admin_private_messages' => 'Private Nachrichten verwalten',
    'admin_settings' => 'Einstellungen verwalten',
    'system_admin_access' => 'Auf den Administrationsbereich zugreifen',
  ),
);
