<?php

declare(strict_types=1);

return array (
  'roles' => 
  array (
    'super_admin' => 
    array (
      'name' => 'Super Administrator',
      'description' => 'Unrestricted system administration',
    ),
    'administrator' => 
    array (
      'name' => 'Administrator',
      'description' => 'System administration and moderation',
    ),
    'moderator' => 
    array (
      'name' => 'Moderator',
      'description' => 'Content and category moderation',
    ),
    'member' => 
    array (
      'name' => 'Member',
      'description' => 'Standard forum membership',
    ),
    'banned' => 
    array (
      'name' => 'Banned',
      'description' => 'Restricted account without publishing rights',
    ),
    'guest' => 
    array (
      'name' => 'Guest',
      'description' => 'Unauthenticated visitor',
    ),
  ),
  'categories' => 
  array (
    'general' => 
    array (
      'name' => 'General Discussion',
      'description' => 'Community discussion',
    ),
  ),
  'tags' => 
  array (
    'general' => 
    array (
      'name' => 'General',
    ),
  ),
  'badges' => 
  array (
    'pioneer' => 
    array (
      'name' => 'Pioneer',
      'description' => 'Early contributor badge',
    ),
  ),
  'errors' => 
  array (
    'admin_role_missing' => 'The initial administrator role is missing.',
    'admin_password_required' => 'ADMIN_INITIAL_PASSWORD is required for the first seed.',
  ),
  'permissions' => 
  array (
    'thread_view' => 'View threads',
    'thread_create' => 'Create threads',
    'thread_edit' => 'Edit own threads',
    'thread_edit_any' => 'Edit all threads',
    'thread_delete' => 'Delete own threads',
    'thread_delete_any' => 'Delete all threads',
    'thread_lock' => 'Lock threads',
    'thread_pin' => 'Pin threads',
    'post_view' => 'View posts',
    'post_create' => 'Create posts',
    'post_edit' => 'Edit own posts',
    'post_edit_any' => 'Edit all posts',
    'post_delete' => 'Delete own posts',
    'post_delete_any' => 'Delete all posts',
    'category_view' => 'View categories',
    'category_create' => 'Create categories',
    'category_edit' => 'Edit categories',
    'category_delete' => 'Delete categories',
    'member_view' => 'View members',
    'member_create' => 'Create members',
    'member_edit' => 'Edit members',
    'member_delete' => 'Delete or ban members',
    'member_edit_role' => 'Change member roles',
    'role_view' => 'View roles',
    'role_create' => 'Create roles',
    'role_edit' => 'Edit roles',
    'role_delete' => 'Delete roles',
    'theme_view' => 'View themes',
    'theme_customize' => 'Customize themes',
    'theme_install' => 'Install themes',
    'plugin_view' => 'View plugins',
    'plugin_manage' => 'Manage plugins',
    'language_view' => 'View languages',
    'language_edit' => 'Edit languages',
    'pm_send' => 'Send private messages',
    'pm_view_all' => 'Audit private messages',
    'moderation_view' => 'View moderation queue',
    'moderation_act' => 'Resolve moderation reports',
    'settings_view' => 'View settings',
    'settings_edit' => 'Edit settings',
    'system_logs' => 'View audit logs',
    'system_backups' => 'Manage backups',
    'admin_access' => 'Access administration',
    'admin_builder' => 'Manage page builder',
    'admin_themes' => 'Manage themes',
    'admin_plugins' => 'Manage plugins',
    'admin_languages' => 'Manage languages',
    'admin_categories' => 'Manage categories',
    'admin_topics' => 'Manage topics',
    'admin_members' => 'Manage members',
    'admin_roles' => 'Manage roles',
    'admin_contact' => 'Manage contact information',
    'admin_social' => 'Manage social links',
    'admin_private_messages' => 'Manage private messages',
    'admin_settings' => 'Manage settings',
    'system_admin_access' => 'Access administration',
  ),
);
