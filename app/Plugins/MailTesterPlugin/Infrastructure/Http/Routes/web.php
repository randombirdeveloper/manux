<?php

declare(strict_types=1);

return array (
  'admin.mail_test' => 
  array (
    'name' => 'admin.mail_test',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTestController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.mail_test',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-test',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'mail-tester',
  ),
  'admin.mail_test.send' => 
  array (
    'name' => 'admin.mail_test.send',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTestController',
      1 => 'sendTest',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.mail_test_send',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-test/send',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'mail-tester',
  ),
);
