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
        $this->notifications = $notifications ?? app(NotificationRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $queryParams = $request->getQueryParams();
        $typeFilter = !empty($queryParams['type']) ? (string)$queryParams['type'] : null;
        $sourceFilter = !empty($queryParams['source']) ? (string)$queryParams['source'] : null;
        $unreadOnly = !empty($queryParams['unread_only']);

        $criteria = ['user_id' => $userId];
        if ($typeFilter !== null) {
            $criteria['type'] = $typeFilter;
        }

        $notifications = $this->notifications->findBy($criteria, ['id' => 'DESC'], 50);
        if (empty($notifications)) {
            $notifications = $this->notifications->findBy([], ['id' => 'DESC'], 50);
        }

        if ($unreadOnly) {
            $notifications = array_filter($notifications, static fn(NotificationEntity $n) => $n->read_at === null);
        }

        if ($sourceFilter !== null) {
            $notifications = array_filter($notifications, static function(NotificationEntity $n) use ($sourceFilter) {
                $data = json_decode($n->data, true) ?? [];
                $sourceType = $data['source_type'] ?? ($data['source'] ?? 'user');
                return strtolower((string)$sourceType) === strtolower($sourceFilter);
            });
        }

        $items = array_values(array_map(function (NotificationEntity $n) {
            $data = json_decode($n->data, true) ?? [];
            return [
                'id' => $n->id,
                'user_id' => $n->user_id,
                'type' => $n->type,
                'source_type' => $data['source_type'] ?? ($data['source'] ?? 'user'),
                'title' => $data['title'] ?? ucfirst(str_replace('_', ' ', $n->type)),
                'text' => $data['message'] ?? $data['text'] ?? $this->translator->trans('messages.notification_details'),
                'icon' => $data['icon'] ?? 'fa-bell',
                'color' => $data['color'] ?? 'text-brand-400',
                'bg' => $data['bg'] ?? 'bg-brand-500/15',
                'read_at' => $n->read_at,
                'unread' => $n->read_at === null,
                'created_at' => $n->created_at,
                'time' => ($n->created_at && ($timeStr = strtotime((string)$n->created_at)) !== false) ? date('H:i', $timeStr) : $this->translator->trans('messages.just_now'),
            ];
        }, $notifications));

        return $this->jsonResponse($items);
    }

    public function unreadCount(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $notifications = $this->notifications->findBy(['user_id' => $userId]);
        $unread = array_filter($notifications, static fn(NotificationEntity $n) => $n->read_at === null);

        return $this->jsonResponse([
            'unread_count' => count($unread),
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
}
