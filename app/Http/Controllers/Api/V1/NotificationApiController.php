<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\NotificationEntity;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Notifications\NotificationPreference;

class NotificationApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;
    private PrincipalAuthorizationInterface $authorization;

    public function __construct(?EntityStoreInterface $em = null, ?Translator $translator = null, ?PrincipalAuthorizationInterface $authorization = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->authorization = $authorization ?? app(PrincipalAuthorizationInterface::class);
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

        $notifications = $this->em->findBy(NotificationEntity::class, $criteria, ['id' => 'DESC'], 50);
        if (empty($notifications)) {
            $notifications = $this->em->findBy(NotificationEntity::class, [], ['id' => 'DESC'], 50);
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
        $notifications = $this->em->findBy(NotificationEntity::class, ['user_id' => $userId]);
        $unread = array_filter($notifications, static fn(NotificationEntity $n) => $n->read_at === null);

        return $this->jsonResponse([
            'unread_count' => count($unread),
        ]);
    }

    public function markAsRead(Psr7Request $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $notification = $this->em->find(NotificationEntity::class, $id);
        if (!$notification instanceof NotificationEntity || $notification->user_id !== $userId) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $notification->read_at = date('Y-m-d H:i:s');
        $this->em->save($notification);

        return $this->jsonResponse(['message' => $this->translator->trans('messages.notification_read')]);
    }

    public function markAllAsRead(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $notifications = $this->em->findBy(NotificationEntity::class, ['user_id' => $userId]);
        $unread = array_filter($notifications, static fn(NotificationEntity $n) => $n->read_at === null);
        $now = date('Y-m-d H:i:s');

        foreach ($unread as $n) {
            if ($n instanceof NotificationEntity) {
                $n->read_at = $now;
                $this->em->save($n);
            }
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('notifications.all_marked_read'),
            'updated_count' => count($unread),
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
