<?php

declare(strict_types=1);

return array (
  'auth.oauth.redirect' => 
  array (
    'name' => 'auth.oauth.redirect',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthOAuthWebController',
      1 => 'redirect',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.oauth_redirect',
    'prefix_href' => '',
    'slug' => '/auth/oauth/{provider}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'auth.oauth.callback' => 
  array (
    'name' => 'auth.oauth.callback',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthOAuthWebController',
      1 => 'callback',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.oauth_callback',
    'prefix_href' => '',
    'slug' => '/auth/oauth/{provider}/callback',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'healthz' => 
  array (
    'name' => 'healthz',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\HealthController',
      1 => 'healthz',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.healthz',
    'prefix_href' => '',
    'slug' => '/healthz',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'readyz' => 
  array (
    'name' => 'readyz',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\HealthController',
      1 => 'readyz',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.readyz',
    'prefix_href' => '',
    'slug' => '/readyz',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'metrics' => 
  array (
    'name' => 'metrics',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\MetricsController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.metrics',
    'prefix_href' => '',
    'slug' => '/metrics',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'graphql' => 
  array (
    'name' => 'graphql',
    'callback' => 
    array (
      0 => 'App\\GraphQL\\GraphQLController',
      1 => 'handle',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.graphql',
    'prefix_href' => '',
    'slug' => '/graphql',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'feed.index' => 
  array (
    'name' => 'feed.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\FeedController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.feed',
    'prefix_href' => '',
    'slug' => '/feed',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'feed.category' => 
  array (
    'name' => 'feed.category',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\FeedController',
      1 => 'category',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.feed_category',
    'prefix_href' => '',
    'slug' => '/feed/category/{slug}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'feed.thread' => 
  array (
    'name' => 'feed.thread',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\FeedController',
      1 => 'thread',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.feed_thread',
    'prefix_href' => '',
    'slug' => '/feed/thread/{id}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'static.themes' => 
  array (
    'name' => 'static.themes',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\AssetController',
      1 => 'theme',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.static_themes',
    'prefix_href' => '',
    'slug' => '/themes/{path:.*}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'static.assets' => 
  array (
    'name' => 'static.assets',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\AssetController',
      1 => 'public',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.static_assets',
    'prefix_href' => '',
    'slug' => '/assets/{path:.*}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'admin.dashboard' => 
  array (
    'name' => 'admin.dashboard',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AdminBuilderWebController',
      1 => 'dashboard',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.dashboard',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.admin_access',
    'plugin' => NULL,
  ),
  'admin.builder' => 
  array (
    'name' => 'admin.builder',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AdminBuilderWebController',
      1 => 'builder',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.builder',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/builder/{slug}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.pagebuilder.use',
    'plugin' => NULL,
  ),
  'admin.plugins' => 
  array (
    'name' => 'admin.plugins',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.plugins',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.view',
    'plugin' => NULL,
  ),
  'admin.plugins.add' => 
  array (
    'name' => 'admin.plugins.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'href' => 'routes.plugins_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.store' => 
  array (
    'name' => 'admin.plugins.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.plugins_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.edit' => 
  array (
    'name' => 'admin.plugins.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.plugins_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.update' => 
  array (
    'name' => 'admin.plugins.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.plugins_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.toggle' => 
  array (
    'name' => 'admin.plugins.toggle',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'toggle',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.plugins_toggle',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/toggle/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.uninstall' => 
  array (
    'name' => 'admin.plugins.uninstall',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'uninstall',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.plugins_uninstall',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/uninstall/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.bulk' => 
  array (
    'name' => 'admin.plugins.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.plugins_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.languages' => 
  array (
    'name' => 'admin.languages',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.languages',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.view',
    'plugin' => NULL,
  ),
  'admin.languages.add' => 
  array (
    'name' => 'admin.languages.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.languages_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.languages.store' => 
  array (
    'name' => 'admin.languages.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.languages_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.languages.edit' => 
  array (
    'name' => 'admin.languages.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.languages_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.languages.update' => 
  array (
    'name' => 'admin.languages.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.languages_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.languages.default' => 
  array (
    'name' => 'admin.languages.default',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'setDefault',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.languages_default',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/default/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.languages.bulk' => 
  array (
    'name' => 'admin.languages.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.languages_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.contact' => 
  array (
    'name' => 'admin.contact',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminContactController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.contact',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/contact',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.view',
    'plugin' => NULL,
  ),
  'admin.contact.store' => 
  array (
    'name' => 'admin.contact.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminContactController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.contact_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/contact',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => NULL,
  ),
  'admin.private_messages' => 
  array (
    'name' => 'admin.private_messages',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrivateMessageController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.private_messages',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/private-messages',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'pm.view_all',
    'plugin' => NULL,
  ),
  'admin.private_messages.view' => 
  array (
    'name' => 'admin.private_messages.view',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrivateMessageController',
      1 => 'view',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.private_messages_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/private-messages/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'pm.view_all',
    'plugin' => NULL,
  ),
  'admin.settings' => 
  array (
    'name' => 'admin.settings',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSettingsController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.settings',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/settings',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.view',
    'plugin' => NULL,
  ),
  'admin.settings.store' => 
  array (
    'name' => 'admin.settings.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSettingsController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.settings',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/settings',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => NULL,
  ),
  'admin.audit' => 
  array (
    'name' => 'admin.audit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuditController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.audit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/audit',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.logs' => 
  array (
    'name' => 'admin.logs',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLogController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.logs',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/logs',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.queue' => 
  array (
    'name' => 'admin.queue',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.queue',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.backups' => 
  array (
    'name' => 'admin.backups',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.backups',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.backups.add' => 
  array (
    'name' => 'admin.backups.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.backups_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.backups.store' => 
  array (
    'name' => 'admin.backups.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.backups_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.backups.download' => 
  array (
    'name' => 'admin.backups.download',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'download',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.backups_download',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/download/{file}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.backups.delete' => 
  array (
    'name' => 'admin.backups.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.backups_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/delete/{file}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.backups.schedule' => 
  array (
    'name' => 'admin.backups.schedule',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'updateSchedule',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.backups_schedule',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/schedule',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.badges.add' => 
  array (
    'name' => 'admin.badges.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.badges_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.badges.store' => 
  array (
    'name' => 'admin.badges.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.badges_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.badges.edit' => 
  array (
    'name' => 'admin.badges.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.badges_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.badges.update' => 
  array (
    'name' => 'admin.badges.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.badges_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.badges.delete' => 
  array (
    'name' => 'admin.badges.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.badges_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.badges.bulk' => 
  array (
    'name' => 'admin.badges.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.badges_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.audit.view' => 
  array (
    'name' => 'admin.audit.view',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuditController',
      1 => 'view',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.audit_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/audit/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.queue.retry' => 
  array (
    'name' => 'admin.queue.retry',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'retry',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.queue_retry',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/retry/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.queue.view' => 
  array (
    'name' => 'admin.queue.view',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'view',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.queue_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.queue.bulk' => 
  array (
    'name' => 'admin.queue.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.queue_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.queue.delete' => 
  array (
    'name' => 'admin.queue.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.queue_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.queue.purge' => 
  array (
    'name' => 'admin.queue.purge',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'purge',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.queue_purge',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/purge',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.logs.download' => 
  array (
    'name' => 'admin.logs.download',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLogController',
      1 => 'download',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.logs_download',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/logs/download',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.notification_templates' => 
  array (
    'name' => 'admin.notification_templates',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.notification_templates',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.notification_templates.add' => 
  array (
    'name' => 'admin.notification_templates.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.notification_templates_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.notification_templates.store' => 
  array (
    'name' => 'admin.notification_templates.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.notification_templates_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.notification_templates.edit' => 
  array (
    'name' => 'admin.notification_templates.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.notification_templates_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.notification_templates.update' => 
  array (
    'name' => 'admin.notification_templates.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.notification_templates_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.notification_templates.delete' => 
  array (
    'name' => 'admin.notification_templates.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.notification_templates_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.outbox' => 
  array (
    'name' => 'admin.outbox',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.outbox',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.outbox.retry' => 
  array (
    'name' => 'admin.outbox.retry',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'retry',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.outbox_retry',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox/retry/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.outbox.purge' => 
  array (
    'name' => 'admin.outbox.purge',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'purge',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.outbox_purge',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox/purge',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.post_revisions' => 
  array (
    'name' => 'admin.post_revisions',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPostRevisionController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.post_revisions',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/post-revisions',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'moderation.view',
    'plugin' => NULL,
  ),
  'admin.post_revisions.view' => 
  array (
    'name' => 'admin.post_revisions.view',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPostRevisionController',
      1 => 'view',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.post_revisions_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/post-revisions/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'moderation.view',
    'plugin' => NULL,
  ),
  'admin.post_revisions.revert' => 
  array (
    'name' => 'admin.post_revisions.revert',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPostRevisionController',
      1 => 'revert',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.post_revisions_revert',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/post-revisions/revert/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'moderation.act',
    'plugin' => NULL,
  ),
  'admin.webhook_deliveries' => 
  array (
    'name' => 'admin.webhook_deliveries',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookDeliveryController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.webhook_deliveries',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhook-deliveries',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.honeypot.clear' => 
  array (
    'name' => 'admin.honeypot.clear',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminHoneypotController',
      1 => 'clear',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.honeypot_clear',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/honeypot/clear',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.system' => 
  array (
    'name' => 'admin.system',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSystemController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.system',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/system',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.security' => 
  array (
    'name' => 'admin.security',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSecurityCenterController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.security',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/security',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.security.ban' => 
  array (
    'name' => 'admin.security.ban',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSecurityCenterController',
      1 => 'ban',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.security_ban',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/security/ban',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.security.unban' => 
  array (
    'name' => 'admin.security.unban',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSecurityCenterController',
      1 => 'unban',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.security_unban',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/security/unban/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.maintenance' => 
  array (
    'name' => 'admin.maintenance',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.maintenance',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.maintenance.cache' => 
  array (
    'name' => 'admin.maintenance.cache',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'clearCache',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.maintenance_cache',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/cache',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.maintenance.toggle' => 
  array (
    'name' => 'admin.maintenance.toggle',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'toggleMaintenance',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.maintenance_toggle',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/toggle',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.maintenance.optimize' => 
  array (
    'name' => 'admin.maintenance.optimize',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'optimizeDb',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.maintenance_optimize',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/optimize',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.maintenance.prune' => 
  array (
    'name' => 'admin.maintenance.prune',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'pruneData',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.maintenance_prune',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/prune',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
);
