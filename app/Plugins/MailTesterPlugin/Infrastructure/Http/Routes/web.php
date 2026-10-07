<?php

declare(strict_types=1);

return  [
  'admin.mail_test' =>
   [
    'name' => 'admin.mail_test',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTestController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.mail_test',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-test',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'mail-tester',
  ],
  'admin.mail_test.send' =>
   [
    'name' => 'admin.mail_test.send',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTestController',
      1 => 'sendTest',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.mail_test_send',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-test/send',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'mail-tester',
  ],
];
