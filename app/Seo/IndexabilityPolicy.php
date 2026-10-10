<?php

declare(strict_types=1);

namespace App\Seo;

use App\Seo\Contracts\IndexabilityPolicyInterface;

final class IndexabilityPolicy implements IndexabilityPolicyInterface
{
    private const NON_INDEXABLE_ROUTES = [
        'login',
        'login.post',
        'register',
        'register.post',
        'logout',
        'admin.login',
        'admin.login.post',
        'admin.logout',
        'admin.dashboard',
        '2fa.setup',
        '2fa.verify',
        '2fa.disable',
        'media.lists.mine',
    ];

    private const NON_INDEXABLE_PATH_PREFIXES = [
        '/auth/',
        '/api/',
    ];

    private const NOINDEX_CONTENT_TYPES = [
        'search',
        'login',
        'register',
        'admin',
        'settings',
        'notification',
        'message',
        'bookmark',
        'subscription',
    ];

    private const NON_INDEXABLE_VISIBILITIES = [
        'private',
        'draft',
        'moderation',
        'deleted',
    ];

    public function isIndexable(SeoPageContext $context): bool
    {
        if (in_array($context->visibility, self::NON_INDEXABLE_VISIBILITIES, true)) {
            return false;
        }

        if (in_array($context->routeName, self::NON_INDEXABLE_ROUTES, true)) {
            return false;
        }

        if ($this->matchesNonIndexablePath($context->requestPath)) {
            return false;
        }

        if ($context->contentType !== null && in_array($context->contentType, self::NOINDEX_CONTENT_TYPES, true)) {
            return false;
        }

        if ($context->contentType === 'profile') {
            return $this->isProfileIndexable($context);
        }

        return true;
    }

    public function isSitemapEligible(SeoPageContext $context): bool
    {
        if (!$this->isIndexable($context)) {
            return false;
        }

        if ($context->isPaginated()) {
            return false;
        }

        if ($context->contentType === 'search') {
            return false;
        }

        if ($context->contentType === 'profile') {
            return false;
        }

        return true;
    }

    private function isProfileIndexable(SeoPageContext $context): bool
    {
        if ($context->entity === null) {
            return false;
        }

        $entity = $context->entity;

        if (is_array($entity)) {
            $postCount = (int)($entity['post_count'] ?? $entity['thread_count'] ?? 0);
            $isPublic = !empty($entity['is_public'] ?? true);
            return $isPublic && $postCount >= 5;
        }

        if (is_object($entity)) {
            $postCount = (int)($entity->post_count ?? $entity->thread_count ?? 0);
            $isPublic = (bool)($entity->is_public ?? true);
            return $isPublic && $postCount >= 5;
        }

        return false;
    }

    private function matchesNonIndexablePath(string $path): bool
    {
        $normalizedPath = '/' . trim($path, '/');

        $adminDir = function_exists('admin_dir') ? admin_dir() : (function_exists('admin_prefix') ? admin_prefix() : 'admin');
        $adminBases = ['/' . trim($adminDir, '/')];
        if (function_exists('__')) {
            $supportedLocales = supported_locales();
            foreach ($supportedLocales as $loc) {
                $transAdmin = __('routes.admin_prefix', [], $loc);
                if ($transAdmin !== '' && $transAdmin !== 'routes.admin_prefix' && !str_starts_with($transAdmin, 'routes.')) {
                    $adminBases[] = '/' . trim($transAdmin, '/');
                }
            }
        }
        foreach (array_unique($adminBases) as $ab) {
            if ($normalizedPath === $ab || str_starts_with($normalizedPath, $ab . '/')) {
                return true;
            }
        }

        $nonIndexableRouteNames = [
            'login', 'login.post', 'register', 'register.post', 'logout',
            'admin.login', 'admin.login.post', 'admin.logout', 'admin.dashboard',
            'notifications.index', 'conversations.index', 'conversations.show',
            'messages.index',
            'bookmarks.index', 'subscriptions.index', 'user.settings',
            'media.lists.mine',
        ];
        if (class_exists(\App\Core\Routing\RouteCatalog::class)) {
            $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
            foreach ($nonIndexableRouteNames as $name) {
                $def = $catalog->get($name);
                if ($def !== null) {
                    foreach ($catalog->getPathResolver()->resolveRegistrationPaths($def) as $rp) {
                        $p = '/' . trim($rp, '/');
                        if ($normalizedPath === $p || str_starts_with($normalizedPath, $p . '/')) {
                            return true;
                        }
                    }
                }
            }
        }

        foreach (self::NON_INDEXABLE_PATH_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }
        return false;
    }
}
