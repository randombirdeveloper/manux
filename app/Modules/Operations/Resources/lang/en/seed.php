<?php

declare(strict_types=1);

return  [
  'badges' =>
   [
    'pioneer' =>
     [
      'description' => 'Early contributor badge',
      'name' => 'Pioneer',
    ],
  ],
  'categories' =>
   [
    'general' =>
     [
      'description' => 'Community discussion',
      'name' => 'General Discussion',
    ],
  ],
  'errors' =>
   [
    'admin_password_required' => 'ADMIN_INITIAL_PASSWORD is required for the first seed.',
    'admin_role_missing' => 'The initial administrator role is missing.',
  ],
  'permissions' =>
   [
    'admin_access' => 'Access administration',
    'admin_builder' => 'Manage page builder',
    'admin_categories' => 'Manage categories',
    'admin_contact' => 'Manage contact information',
    'admin_languages' => 'Manage languages',
    'admin_members' => 'Manage members',
    'admin_plugins' => 'Manage plugins',
    'admin_private_messages' => 'Manage private messages',
    'admin_roles' => 'Manage roles',
    'admin_settings' => 'Manage settings',
    'admin_social' => 'Manage social links',
    'admin_themes' => 'Manage themes',
    'admin_topics' => 'Manage topics',
    'category_create' => 'Create categories',
    'category_delete' => 'Delete categories',
    'category_edit' => 'Edit categories',
    'category_view' => 'View categories',
    'language_edit' => 'Edit languages',
    'language_view' => 'View languages',
    'member_create' => 'Create members',
    'member_delete' => 'Delete or ban members',
    'member_edit' => 'Edit members',
    'member_edit_role' => 'Change member roles',
    'member_view' => 'View members',
    'moderation_act' => 'Resolve moderation reports',
    'moderation_view' => 'View moderation queue',
    'plugin_manage' => 'Manage plugins',
    'plugin_view' => 'View plugins',
    'pm_send' => 'Send private messages',
    'pm_view_all' => 'Audit private messages',
    'post_create' => 'Create posts',
    'post_delete' => 'Delete own posts',
    'post_delete_any' => 'Delete all posts',
    'post_edit' => 'Edit own posts',
    'post_edit_any' => 'Edit all posts',
    'post_view' => 'View posts',
    'role_create' => 'Create roles',
    'role_delete' => 'Delete roles',
    'role_edit' => 'Edit roles',
    'role_view' => 'View roles',
    'settings_edit' => 'Edit settings',
    'settings_view' => 'View settings',
    'system_admin_access' => 'Access administration',
    'system_backups' => 'Manage backups',
    'system_logs' => 'View audit logs',
    'theme_customize' => 'Customize themes',
    'theme_install' => 'Install themes',
    'theme_pagebuilder_publish' => 'Publish page builder layouts',
    'theme_pagebuilder_use' => 'Use page builder',
    'theme_view' => 'View themes',
    'thread_create' => 'Create threads',
    'thread_delete' => 'Delete own threads',
    'thread_delete_any' => 'Delete all threads',
    'thread_edit' => 'Edit own threads',
    'thread_edit_any' => 'Edit all threads',
    'thread_lock' => 'Lock threads',
    'thread_pin' => 'Pin threads',
    'thread_view' => 'View threads',
  ],
  'quests' =>
   [
    'reply' =>
     [
      'description' => 'Post 3 replies to discussions today',
      'name' => 'Post 3 Replies',
    ],
    'thread' =>
     [
      'description' => 'Start a new discussion thread today',
      'name' => 'Create a Thread',
    ],
    'vote' =>
     [
      'description' => 'Cast 5 votes on community content',
      'name' => 'Cast 5 Votes',
    ],
  ],
  'roles' =>
   [
    'administrator' =>
     [
      'description' => 'System administration and moderation',
      'name' => 'Administrator',
    ],
    'banned' =>
     [
      'description' => 'Restricted account without publishing rights',
      'name' => 'Banned',
    ],
    'guest' =>
     [
      'description' => 'Unauthenticated visitor',
      'name' => 'Guest',
    ],
    'member' =>
     [
      'description' => 'Standard forum membership',
      'name' => 'Member',
    ],
    'moderator' =>
     [
      'description' => 'Content and category moderation',
      'name' => 'Moderator',
    ],
    'super_admin' =>
     [
      'description' => 'Unrestricted system administration',
      'name' => 'Super Administrator',
    ],
    'vip' =>
     [
      'description' => 'Supporter membership with special privileges',
      'name' => 'VIP Member',
    ],
  ],
  'shop' =>
   [
    'colored_username' => 'Colored Username',
    'hide_ads' => 'Hide Advertisements',
    'profile_frame' => 'Profile Frame',
    'special_badge' => 'Special Badge',
  ],
  'tags' =>
   [
    'general' =>
     [
      'name' => 'General',
    ],
  ],
];
