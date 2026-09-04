<?php

declare(strict_types=1);

return array (
  'threads.summarize' => 
  array (
    'name' => 'threads.summarize',
    'callback' => 
    array (
      0 => 'App\\Plugins\\AiAssistantPlugin\\Controllers\\AiAssistantController',
      1 => 'summarize',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.threads_summarize',
    'prefix_href' => '',
    'slug' => '/threads/{id}/summarize',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => 'ai_assistant',
  ),
  'admin.ai_assistant' => 
  array (
    'name' => 'admin.ai_assistant',
    'callback' => 
    array (
      0 => 'App\\Plugins\\AiAssistantPlugin\\Controllers\\AdminAiSettingsController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.ai_assistant',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/ai-assistant',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'ai_assistant',
  ),
  'admin.ai_assistant.save' => 
  array (
    'name' => 'admin.ai_assistant.save',
    'callback' => 
    array (
      0 => 'App\\Plugins\\AiAssistantPlugin\\Controllers\\AdminAiSettingsController',
      1 => 'save',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.ai_assistant',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/ai-assistant',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'ai_assistant',
  ),
);
