<?php

declare(strict_types=1);

return array (
  'admin.plugins.site_seo' => 
  array (
    'name' => 'admin.plugins.site_seo',
    'callback' => 
    array (
      0 => 'App\\Plugins\\SiteSeoPlugin\\Controllers\\AdminSiteSeoController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.plugins_site_seo',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/site-seo',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => 'site_seo',
  ),
  'admin.plugins.site_seo.update' => 
  array (
    'name' => 'admin.plugins.site_seo.update',
    'callback' => 
    array (
      0 => 'App\\Plugins\\SiteSeoPlugin\\Controllers\\AdminSiteSeoController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.plugins_site_seo_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/site-seo',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => 'site_seo',
  ),
);
