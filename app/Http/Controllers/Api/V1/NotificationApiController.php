<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\NotificationEntity;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class NotificationApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;

    public function __construct(?EntityStoreInterface $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $notifications = $this->em->findBy(NotificationEntity::class, ['user_id' => $userId], ['id' => 'DESC'], 50);

        $items = array_map(function (NotificationEntity $n) {
            $data = json_decode($n->data ?? '{}', true) ?? [];
            return [
                'id' => $n->id,
                'user_id' => $n->user_id,
                'type' => $n->type,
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
        }, $notifications);

        return $this->jsonResponse(['data' => $items]);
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
}
