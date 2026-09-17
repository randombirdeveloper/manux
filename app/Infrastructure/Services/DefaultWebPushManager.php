<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\WebPushDeliveryInterface;
use App\Application\Contracts\WebPushManagerInterface;
use App\Domain\Entities\SystemSetting;
use Throwable;

class DefaultWebPushManager implements WebPushManagerInterface
{
    private ?EntityStoreInterface $entityStore;
    private ?WebPushDeliveryInterface $delivery;

    public function __construct(?EntityStoreInterface $entityStore = null, ?WebPushDeliveryInterface $delivery = null)
    {
        $this->entityStore = $entityStore ?? (app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->delivery = $delivery;
    }

    public function isEnabled(): bool
    {
        return $this->delivery !== null && $this->getPublicKey() !== '';
    }

    public function getPublicKey(): string
    {
        return trim((string)($_ENV['WEB_PUSH_VAPID_PUBLIC_KEY'] ?? ''));
    }

    public function subscribe(int $userId, array $subscriptionData): bool
    {
        if (!$this->isEnabled() || $this->entityStore === null) {
            return false;
        }
        $endpoint = trim((string)($subscriptionData['endpoint'] ?? ''));
        if ($endpoint === '') {
            return false;
        }

        try {
            $key = "webpush_sub_{$userId}_" . md5($endpoint);
            $val = json_encode([
                'user_id' => $userId,
                'endpoint' => $endpoint,
                'keys' => $subscriptionData['keys'] ?? [],
                'subscribed_at' => date('Y-m-d H:i:s'),
            ], JSON_UNESCAPED_UNICODE);

            $setting = $this->entityStore->find(SystemSetting::class, $key);
            if (!$setting instanceof SystemSetting) {
                $setting = new SystemSetting();
                $setting->key_name = $key;
            }
            $setting->value_text = (string)$val;
            $setting->updated_at = date('Y-m-d H:i:s');
            $this->entityStore->persist($setting);

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function unsubscribe(int $userId, string $endpoint): bool
    {
        if (!$this->isEnabled() || $this->entityStore === null) {
            return false;
        }
        try {
            $key = "webpush_sub_{$userId}_" . md5(trim($endpoint));
            $setting = $this->entityStore->find(SystemSetting::class, $key);
            if ($setting !== null) {
                $this->entityStore->delete($setting);
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function sendPushNotification(int $userId, string $title, string $body, string $targetUrl = '/'): bool
    {
        if (!$this->isEnabled() || $this->entityStore === null) {
            return false;
        }
        try {
            $settings = $this->entityStore->findBy(SystemSetting::class, ['key_name' => ['LIKE', "webpush_sub_{$userId}_%"]]);
            $hasSent = false;
            foreach ($settings as $setting) {
                $sub = json_decode($setting->value_text, true);
                if (is_array($sub) && !empty($sub['endpoint'])) {
                    $payload = [
                        'title' => $title,
                        'body' => $body,
                        'icon' => '/assets/icons/icon-192.png',
                        'badge' => '/assets/icons/badge-72.png',
                        'data' => ['url' => $targetUrl],
                    ];

                    $hasSent = $this->delivery?->send((string)$sub['endpoint'], (array)($sub['keys'] ?? []), $payload) === true || $hasSent;
                }
            }
            return $hasSent;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function getManifest(): array
    {
        return [
            'name' => __('plugins.web_push.manifest_name'),
            'short_name' => __('plugins.web_push.manifest_short_name'),
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => '#0F172A',
            'theme_color' => '#6366F1',
            'icons' => [
                [
                    'src' => '/assets/icons/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                ],
                [
                    'src' => '/assets/icons/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                ],
            ],
        ];
    }

    public function getPwaMode(): string
    {
        if ($this->entityStore !== null) {
            $setting = $this->entityStore->find(SystemSetting::class, 'pwa_mode');
            if ($setting instanceof SystemSetting && in_array($setting->value_text, ['install_only', 'offline'], true)) {
                return $setting->value_text;
            }
        }
        return (string)\App\Core\Config::get('pwa.mode', 'offline');
    }

    public function getServiceWorkerScript(): string
    {
        $defaultTitle = json_encode(__('plugins.web_push.default_title'), JSON_THROW_ON_ERROR);
        $defaultBody = json_encode(__('plugins.web_push.default_body'), JSON_THROW_ON_ERROR);
        $mode = $this->getPwaMode();

        if ($mode === 'install_only') {
            return "self.addEventListener('install', function(event) {
    self.skipWaiting();
});

self.addEventListener('activate', function(event) {
    self.clients.claim();
});

self.addEventListener('push', function(event) {
    if (!(self.Notification && self.Notification.permission === 'granted')) {
        return;
    }
    const data = event.data ? event.data.json() : { title: {$defaultTitle}, body: {$defaultBody} };
    event.waitUntil(
        self.registration.showNotification(data.title || {$defaultTitle}, {
            body: data.body || '',
            icon: data.icon || '/favicon.ico',
            data: { url: data.url || '/' }
        })
    );
});

self.addEventListener('notificationclick', function(event) {
    event.notification.close();
    var targetUrl = (event.notification.data && event.notification.data.url) ? event.notification.data.url : '/';
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function(clientList) {
            for (var i = 0; i < clientList.length; i++) {
                var client = clientList[i];
                if (client.url === targetUrl && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});";
        }

        $threadPrefixes = ['threads'];
        if (function_exists('route_path')) {
            $threadPrefixes[] = trim(route_path('threads.index'), '/');
            $threadPrefixes[] = trim(route_path('threads.index', [], 'en'), '/');
            $threadPrefixes[] = trim(route_path('threads.index', [], 'tr'), '/');
            $threadPrefixes[] = trim(route_path('threads.index', [], 'de'), '/');
        }
        $threadPrefixesJson = json_encode(array_values(array_unique(array_map(static fn($p) => '/' . trim($p, '/') . '/', $threadPrefixes))));

        return "var CACHE_PREFIX = 'forum-pwa-';
var CACHE_NAME = CACHE_PREFIX + 'v2';
var APP_SHELL = ['/', '/favicon.ico'];

self.addEventListener('install', function(event) {
    event.waitUntil(caches.open(CACHE_NAME).then(function(cache) { return cache.addAll(APP_SHELL); }));
    self.skipWaiting();
});

self.addEventListener('activate', function(event) {
    event.waitUntil(caches.keys().then(function(keys) {
        return Promise.all(keys.filter(function(key) { return key.indexOf(CACHE_PREFIX) === 0 && key !== CACHE_NAME; }).map(function(key) { return caches.delete(key); }));
    }));
    self.clients.claim();
});

self.addEventListener('fetch', function(event) {
    if (event.request.method !== 'GET') {
        return;
    }
    var url = new URL(event.request.url);
    if (url.origin !== self.location.origin) {
        return;
    }
    if (url.pathname.indexOf('/assets/') === 0 || url.pathname === '/favicon.ico') {
        event.respondWith(caches.match(event.request).then(function(cached) {
            var refreshed = fetch(event.request).then(function(response) {
                if (response.ok) {
                    caches.open(CACHE_NAME).then(function(cache) { cache.put(event.request, response.clone()); });
                }
                return response;
            });
            return cached || refreshed;
        }));
        return;
    }
    if (url.pathname.indexOf('/api/') === 0) {
        event.respondWith(fetch(event.request).catch(function() { return caches.match(event.request); }));
        return;
    }
    var isThread = " . $threadPrefixesJson . ".some(function(p) { return url.pathname.indexOf(p) === 0; });
    if (url.pathname === '/' || isThread) {
        event.respondWith(fetch(event.request).then(function(response) {
            var cacheControl = response.headers.get('Cache-Control') || '';
            if (response.ok && cacheControl.indexOf('private') === -1 && cacheControl.indexOf('no-store') === -1) {
                caches.open(CACHE_NAME).then(function(cache) { cache.put(event.request, response.clone()); });
            }
            return response;
        }).catch(function() { return caches.match(event.request).then(function(cached) { return cached || caches.match('/'); }); }));
    }
});

self.addEventListener('push', function(event) {
    if (!(self.Notification && self.Notification.permission === 'granted')) {
        return;
    }
    const data = event.data ? event.data.json() : { title: {$defaultTitle}, body: {$defaultBody} };
    event.waitUntil(
        self.registration.showNotification(data.title || {$defaultTitle}, {
            body: data.body || '',
            icon: data.icon || '/assets/icons/icon-192.png',
            data: data.data || { url: '/' }
        })
    );
});

self.addEventListener('notificationclick', function(event) {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) ? event.notification.data.url : '/';
    event.waitUntil(
        clients.matchAll({ type: 'window' }).then(function(windowClients) {
            for (let i = 0; i < windowClients.length; i++) {
                const client = windowClients[i];
                if (client.url === url && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(url);
            }
        })
    );
});";
    }
}
