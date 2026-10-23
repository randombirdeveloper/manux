<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\NotificationEntity;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use App\Notifications\NotificationPreference;

class NotificationApiController extends ApiController
{
    private NotificationRepositoryInterface $notifications;
    private Translator $translator;

    public function __construct(?NotificationRepositoryInterface $notifications = null, ?Translator $translator = null)
    {
        $this->notifications = $notifications ?? $this->resolveService(NotificationRepositoryInterface::class);
        $this->translator = $translator ?? $this->resolveService(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $queryParams = $request->getQueryParams();
        $typeFilter = !empty($queryParams['type']) ? (string)$queryParams['type'] : null;
        $sourceFilter = !empty($queryParams['source']) ? (string)$queryParams['source'] : null;
        $unreadOnly = !empty($queryParams['unread_only']);

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $criteria = ['user_id' => $userId];
        if ($typeFilter !== null) {
            $criteria['type'] = $typeFilter;
        }
        if ($unreadOnly) {
            $criteria['read_at'] = null;
        }
        $sinceId = !empty($queryParams['since_id']) ? (int)$queryParams['since_id'] : null;
        if ($sinceId !== null && $sinceId > 0) {
            $criteria['id'] = ['operator' => '>', 'value' => $sinceId];
        }

        $notifications = $this->notifications->findBy($criteria, ['id' => 'DESC'], 50);

        if ($unreadOnly) {
            $notifications = array_filter($notifications, static fn (NotificationEntity $n) => $n->read_at === null && empty($n->is_read));
        }

        if ($sourceFilter !== null) {
            $notifications = array_filter($notifications, static function (NotificationEntity $n) use ($sourceFilter) {
                $data = json_decode($n->data, true) ?? [];
                $sourceType = $data['source_type'] ?? ($data['source'] ?? 'user');
                return strtolower((string)$sourceType) === strtolower($sourceFilter);
            });
        }

        $items = array_values(array_map(function (NotificationEntity $n) {
            $data = json_decode($n->data, true) ?? [];
            $isRead = ($n->read_at !== null) || (!empty($n->is_read) && $n->is_read == 1);
            [$title, $text] = $this->resolveLocalizedNotificationContent((string)$n->type, $data);
            return [
                'id' => $n->id,
                'user_id' => $n->user_id,
                'type' => $n->type,
                'source_type' => $data['source_type'] ?? ($data['source'] ?? 'user'),
                'title' => $title,
                'text' => $text,
                'url' => $data['url'] ?? $data['target_url'] ?? null,
                'icon' => $data['icon'] ?? 'fa-bell',
                'color' => $data['color'] ?? 'text-brand-400',
                'bg' => $data['bg'] ?? 'bg-brand-500/15',
                'read_at' => $n->read_at,
                'is_read' => $isRead,
                'unread' => !$isRead,
                'created_at' => $n->created_at,
                'time' => ($n->created_at && ($timeStr = strtotime((string)$n->created_at)) !== false) ? date('H:i', $timeStr) : $this->translator->trans('messages.just_now'),
            ];
        }, $notifications));

        $viewMode = (string)($queryParams['view'] ?? '');
        if ($viewMode === 'grouped') {
            $grouped = [];
            foreach ($items as $item) {
                $type = $item['type'];
                if (in_array($type, ['reply', 'new_reply', 'reaction', 'post_reaction', 'thread_reaction'], true)) {
                    $day = substr((string)$item['created_at'], 0, 10);
                    $threadId = $item['data']['thread_id'] ?? 0;
                    $groupKey = "{$type}_{$threadId}_{$day}";
                    if (!isset($grouped[$groupKey])) {
                        $grouped[$groupKey] = $item;
                        $grouped[$groupKey]['group_count'] = 1;
                        $grouped[$groupKey]['sub_items'] = [$item];
                    } else {
                        $count = (int)($grouped[$groupKey]['group_count'] ?? 1);
                        $grouped[$groupKey]['group_count'] = $count + 1;
                        $grouped[$groupKey]['sub_items'][] = $item;
                        if ($item['unread']) {
                            $grouped[$groupKey]['unread'] = true;
                        }
                    }
                } else {
                    $grouped[] = $item;
                }
            }

            $unreadCount = $this->notifications->countUnreadByUser($userId);
            $lastItem = end($items);
            $nextCursor = $lastItem ? (int)$lastItem['id'] : null;

            return $this->jsonResponse([
                'items' => array_values($grouped),
                'unread_count' => $unreadCount,
                'next_cursor' => $nextCursor,
            ]);
        }

        return $this->jsonResponse($items);
    }

    public function unreadCount(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $count = $this->notifications->countUnreadByUser($userId);

        return $this->jsonResponse([
            'unread_count' => $count,
        ]);
    }

    public function markAsRead(Psr7Request $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $notification = $this->notifications->find($id);
        if (!$notification instanceof NotificationEntity || $notification->user_id !== $userId) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $this->notifications->markAsRead($id);

        return $this->jsonResponse(['message' => $this->translator->trans('messages.notification_read')]);
    }

    public function markAllAsRead(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $count = $this->notifications->markAllAsReadForUser($userId);

        return $this->jsonResponse([
            'message' => $this->translator->trans('notifications.all_marked_read'),
            'updated_count' => $count,
        ]);
    }

    public function getPreferences(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $prefs = NotificationPreference::getPreferences($userId);

        return $this->jsonResponse($prefs);
    }

    public function updatePreferences(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        $channels = ['mail', 'database', 'broadcast'];
        foreach ($channels as $channel) {
            if (isset($body[$channel])) {
                NotificationPreference::setPreference($userId, $channel, (bool)$body[$channel]);
            }
        }

        return $this->jsonResponse(NotificationPreference::getPreferences($userId));
    }

    private function resolveLocalizedNotificationContent(string $type, array $data): array
    {
        $locale = function_exists('current_locale') ? (string)current_locale() : $this->translator->getLocale();
        $rawTitle = isset($data['title']) && is_string($data['title']) ? $data['title'] : '';
        $rawText = isset($data['message']) && is_string($data['message'])
            ? $data['message']
            : (isset($data['text']) && is_string($data['text']) ? $data['text'] : '');

        if ($locale === 'tr' && $rawTitle !== '' && $rawText !== '' && !str_starts_with($rawTitle, 'i18n:') && !str_starts_with($rawText, 'i18n:')) {
            return [$rawTitle, $rawText];
        }

        $actor = (string)($data['user'] ?? $data['username'] ?? $data['actor_name'] ?? $data['reactor_name'] ?? '');
        $thread = (string)($data['thread'] ?? $data['thread_title'] ?? '');
        if ($actor === '' && $rawText !== '' && preg_match('/^([^\s]+)\s+kullanıcısı(?:ndan)?/u', $rawText, $m)) {
            $actor = $m[1];
        }
        if ($thread === '' && $rawText !== '' && preg_match('/kullanıcısı\s+(.+?)\s+konusuna/u', $rawText, $m)) {
            $thread = $m[1];
        }
        $actorFallback = $actor !== '' ? $actor : $this->translator->trans('components.forum.author');
        $threadFallback = $thread !== '' ? $thread : $this->translator->trans('messages.threads');
        $typeKey = strtolower(basename(str_replace('\\', '/', $type)));

        return match ($typeKey) {
            'new_reply', 'thread_reply', 'reply', 'post_created' => [
                $this->translator->trans('notifications.center.filter_replies'),
                $this->translator->trans('notifications.new_reply', ['user' => $actorFallback, 'thread' => $threadFallback]),
            ],
            'new_mention', 'mention' => [
                $this->translator->trans('notifications.center.filter_mentions'),
                $this->translator->trans('notifications.new_mention', ['user' => $actorFallback, 'thread' => $threadFallback]),
            ],
            'post_reaction', 'reaction', 'thread_reaction' => [
                $this->translator->trans('notifications.title'),
                $this->translator->trans('notifications.post_reaction', ['user' => $actorFallback, 'thread' => $threadFallback]),
            ],
            'private_message', 'new_message' => [
                $this->translator->trans('theme.header.messages'),
                $this->translator->trans('notifications.new_message', ['user' => $actorFallback]),
            ],
            'system_update', 'system' => [
                $this->translator->trans('notifications.center.filter_system'),
                $locale === 'tr' && $rawText !== '' ? $rawText : $this->translator->trans('notifications.system'),
            ],
            default => [
                $rawTitle !== '' ? (function_exists('localized_value') ? (string)localized_value($rawTitle) : $rawTitle) : ucfirst(str_replace('_', ' ', $type)),
                $rawText !== '' ? (function_exists('localized_value') ? (string)localized_value($rawText) : $rawText) : $this->translator->trans('messages.notification_details'),
            ],
        };
    }
}
