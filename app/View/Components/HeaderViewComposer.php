<?php

declare(strict_types=1);

namespace App\View\Components;

final class HeaderViewComposer
{
    private static array $cache = [];

    public static function getUnreadNotificationsCount(?int $userId = null): int
    {
        if ($userId === null) {
            $userId = function_exists('current_user_id') ? current_user_id() : null;
        }

        if ($userId === null || $userId <= 0) {
            return 0;
        }

        if (array_key_exists($userId, self::$cache)) {
            return self::$cache[$userId];
        }

        $count = 0;
        try {
            if (class_exists(\App\Core\Container::class)) {
                $container = \App\Core\Container::getInstance();
                if ($container->has(\App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface::class)) {
                    $repo = $container->get(\App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface::class);
                    $count = (int)$repo->countUnreadByUser($userId);
                    self::$cache[$userId] = $count;
                    return $count;
                }
                if ($container->has(\App\Domain\Repositories\NotificationRepositoryInterface::class)) {
                    $repo = $container->get(\App\Domain\Repositories\NotificationRepositoryInterface::class);
                    $count = (int)$repo->countUnreadByUser($userId);
                    self::$cache[$userId] = $count;
                    return $count;
                }
            }

            if (class_exists(\App\Modules\Messaging\Application\Service\NotificationQueryService::class)) {
                $service = new \App\Modules\Messaging\Application\Service\NotificationQueryService();
                $count = (int)$service->getUnreadCount($userId);
                self::$cache[$userId] = $count;
                return $count;
            }
        } catch (\Throwable) {
            $count = 0;
        }

        self::$cache[$userId] = $count;
        return $count;
    }

    public static function compose(array $data = []): array
    {
        if (!isset($data['unreadNotificationsCount'])) {
            $userId = isset($data['currentUserId']) ? (int)$data['currentUserId'] : null;
            $data['unreadNotificationsCount'] = self::getUnreadNotificationsCount($userId);
        }

        return $data;
    }

    public static function clearCache(): void
    {
        self::$cache = [];
    }
}
