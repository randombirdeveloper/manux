<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\View\Components\AbstractComponent;

class ActiveMembersComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'active-members';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'users';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'limit' => 12,
            'badge' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'limit' => 'number',
            'badge' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $defaultTitle = (string)__('components.active_members.title');
        $rawTitle = trim((string)($p['title'] ?? ''));
        $title = $rawTitle !== '' ? $this->sanitize($rawTitle) : $defaultTitle;
        $limit = max(1, min(24, (int)($p['limit'] ?? 12)));

        $members = [];
        $totalMembers = 0;
        $userRepo = null;
        if (array_key_exists('members', $slots)) {
            $members = is_array($slots['members']) ? $slots['members'] : [];
            if (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
                $userRepo = app(UserRepositoryInterface::class);
            }
            if ($userRepo instanceof UserRepositoryInterface) {
                $totalMembers = (int)$userRepo->count(['is_active' => 1]);
            }
        } else {
            $isRuntimeHttp = !defined('PHPUNIT_COMPOSER_INSTALL')
                && !defined('__PHPUNIT_PHAR__')
                && ((string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production')) !== 'testing';
            $cacheKey = "widget:active_members:{$limit}";
            $cachedPayload = null;
            if ($isRuntimeHttp && function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)) {
                try {
                    $cachedPayload = app(\App\Cache\HybridCacheManager::class)->get($cacheKey);
                } catch (\Throwable) {
                    $cachedPayload = null;
                }
            }

            if (is_array($cachedPayload) && isset($cachedPayload['members'], $cachedPayload['total'])) {
                $members = (array)$cachedPayload['members'];
                $totalMembers = (int)$cachedPayload['total'];
            } else {
                if (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
                    $userRepo = app(UserRepositoryInterface::class);
                }

                if ($userRepo instanceof UserRepositoryInterface) {
                    $users = $userRepo->findBy(['is_active' => 1], ['id' => 'DESC'], $limit);
                    foreach ($users as $u) {
                        $members[] = [
                            'id' => (int)($u->id ?? 0),
                            'username' => (string)($u->username ?? ''),
                            'avatar' => \App\Core\UploadPathConfig::getAvatarUrl((string)($u->avatar ?? '')),
                        ];
                    }
                    $totalMembers = (int)$userRepo->count(['is_active' => 1]);

                    if ($isRuntimeHttp && function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)) {
                        try {
                            app(\App\Cache\HybridCacheManager::class)->set($cacheKey, [
                                'members' => $members,
                                'total' => $totalMembers,
                            ], 60, ['users', 'forum_stats']);
                        } catch (\Throwable) {
                            $cachedPayload = null;
                        }
                    }
                }
            }
        }

        $widgetId = (string)($slots['widget_id'] ?? uniqid('am_', false));
        $bodyId = "active-members-body-{$widgetId}";
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $storageKey = "collapse_am_{$widgetId}";
        $memberCount = count($members);

        if ($totalMembers <= 0) {
            $totalMembers = $memberCount;
        }

        $badgeProp = trim((string)($p['badge'] ?? ''));
        if ($badgeProp !== '') {
            $badgeText = $this->sanitize($badgeProp);
        } elseif ($totalMembers > 0) {
            $badgeText = $totalMembers === 1
                ? (string)__('components.active_members.count_single', ['count' => (string)$totalMembers])
                : (string)__('components.active_members.count_multiple', ['count' => (string)$totalMembers]);
            if ($badgeText === 'components.active_members.count_single' || $badgeText === 'components.active_members.count_multiple') {
                $badgeText = (string)$totalMembers;
            }
        } else {
            $badgeText = '';
        }

        $memberItems = [];
        foreach ($members as $mem) {
            $mName = $this->sanitize((string)($mem['username'] ?? ''));
            $mAvatar = \App\Core\UploadPathConfig::getAvatarUrl((string)($mem['avatar'] ?? ''));
            $mInitials = mb_strtoupper(mb_substr($mName !== '' ? $mName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
            $mUrl = route('user.profile', ['username' => $mName, 'id' => (string)($mem['id'] ?? 0)]);
            $memberItems[] = [
                'name' => $mName,
                'avatar' => $mAvatar !== '' ? sanitize($mAvatar) : '',
                'initials' => $mInitials,
                'url' => $mUrl,
            ];
        }

        return $this->renderView('theme.default.block.forum.active_members', [
            'title' => $title,
            'badgeText' => $badgeText,
            'bodyId' => $bodyId,
            'storageKey' => $storageKey,
            'collapseLabel' => $collapseLabel,
            'expandLabel' => $expandLabel,
            'emptyText' => $this->sanitize((string)__('components.active_members.empty')),
            'memberItems' => $memberItems,
            'showExpandBtn' => $memberCount > 6,
            'showAllText' => $this->sanitize((string)__('components.active_members.show_all')),
            'showLessText' => $this->sanitize((string)__('components.active_members.show_less')),
        ]);
    }
}
