<?php

declare(strict_types=1);

return  [
  'threads.summarize' =>
   [
    'name' => 'threads.summarize',
    'callback' =>
     [
      0 => 'App\\Plugins\\AiAssistantPlugin\\Controllers\\AiAssistantController',
      1 => 'summarize',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.threads_summarize',
    'prefix_href' => '',
    'slug' => '/threads/{id}/summarize',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => 'ai_assistant',
  ],
  'admin.ai_assistant' =>
   [
    'name' => 'admin.ai_assistant',
    'callback' =>
     [
      0 => 'App\\Plugins\\AiAssistantPlugin\\Controllers\\AdminAiSettingsController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.ai_assistant',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/ai-assistant',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'ai_assistant',
  ],
  'admin.ai_assistant.save' =>
   [
    'name' => 'admin.ai_assistant.save',
    'callback' =>
     [
      0 => 'App\\Plugins\\AiAssistantPlugin\\Controllers\\AdminAiSettingsController',
      1 => 'save',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.ai_assistant',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/ai-assistant',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'ai_assistant',
  ],
];
