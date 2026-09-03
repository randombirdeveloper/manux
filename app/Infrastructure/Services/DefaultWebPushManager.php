<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\WebPushDeliveryInterface;
use App\Application\Contracts\WebPushManagerInterface;
use App\Database\Connection;
use PDO;
use Throwable;

class DefaultWebPushManager implements WebPushManagerInterface
{
    private Connection $connection;
    private ?WebPushDeliveryInterface $delivery;

    public function __construct(?Connection $connection = null, ?WebPushDeliveryInterface $delivery = null)
    {
        $this->connection = $connection ?? app(Connection::class);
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
        if (!$this->isEnabled()) {
            return false;
        }
        $endpoint = trim((string)($subscriptionData['endpoint'] ?? ''));
        if ($endpoint === '') {
            return false;
        }

        try {
            $pdo = $this->connection->getPdo();
            $key = "webpush_sub_{$userId}_" . md5($endpoint);
            $val = json_encode([
                'user_id' => $userId,
                'endpoint' => $endpoint,
                'keys' => $subscriptionData['keys'] ?? [],
                'subscribed_at' => date('Y-m-d H:i:s'),
            ], JSON_UNESCAPED_UNICODE);

            $stmt = $pdo->prepare("INSERT INTO system_settings (`key`, `value`, `created_at`, `updated_at`) VALUES (:k, :v, datetime('now'), datetime('now')) ON CONFLICT(`key`) DO UPDATE SET `value` = :v, `updated_at` = datetime('now')");
            if ($stmt !== false) {
                $stmt->execute(['k' => $key, 'v' => $val]);
                return true;
            }
            return false;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function unsubscribe(int $userId, string $endpoint): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }
        try {
            $pdo = $this->connection->getPdo();
            $key = "webpush_sub_{$userId}_" . md5(trim($endpoint));
            $stmt = $pdo->prepare("DELETE FROM system_settings WHERE `key` = :k");
            if ($stmt !== false) {
                $stmt->execute(['k' => $key]);
                return true;
            }
            return false;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function sendPushNotification(int $userId, string $title, string $body, string $targetUrl = '/'): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("SELECT `value` FROM system_settings WHERE `key` LIKE :prefix");
            if ($stmt !== false) {
                $stmt->execute(['prefix' => "webpush_sub_{$userId}_%"]);
                $hasSent = false;
                while ($val = $stmt->fetchColumn()) {
                    $sub = json_decode((string)$val, true);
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
            }
            return false;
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

    public function getServiceWorkerScript(): string
    {
        $defaultTitle = json_encode(__('plugins.web_push.default_title'), JSON_THROW_ON_ERROR);
        $defaultBody = json_encode(__('plugins.web_push.default_body'), JSON_THROW_ON_ERROR);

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
    if (url.pathname === '/' || url.pathname.indexOf('/threads/') === 0) {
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
