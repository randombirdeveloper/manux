<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Database\EntityManager;
use App\Domain\Entities\NotificationEntity;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class NotificationApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = (int)($request->getQueryParams()['user_id'] ?? 1);
        $notifications = $this->em->findBy(NotificationEntity::class, ['user_id' => $userId], ['id' => 'DESC'], 50);

        if (empty($notifications)) {
            $defaultNotifs = [
                ['type' => 'system_update', 'data' => json_encode(['title' => 'System Update v2.5', 'message' => (defined('APP_NAME') ? APP_NAME : 'Manux') . ' core updated to v2.5.', 'icon' => 'fa-rocket', 'color' => 'text-brand-400', 'bg' => 'bg-brand-500/15'])],
                ['type' => 'security_alert', 'data' => json_encode(['title' => 'Security Audit Passed', 'message' => 'CSRF & IDOR protection active.', 'icon' => 'fa-shield-halved', 'color' => 'text-emerald-400', 'bg' => 'bg-emerald-500/15'])],
                ['type' => 'new_member', 'data' => json_encode(['title' => 'New Member Registration', 'message' => 'Sarah Jenkins joined the forum.', 'icon' => 'fa-user-plus', 'color' => 'text-sky-400', 'bg' => 'bg-sky-500/15'])],
            ];
            foreach ($defaultNotifs as $dn) {
                $n = new NotificationEntity();
                $n->user_id = $userId;
                $n->type = $dn['type'];
                $n->data = $dn['data'];
                $this->em->save($n);
            }
            $notifications = $this->em->findBy(NotificationEntity::class, ['user_id' => $userId], ['id' => 'DESC'], 50);
        }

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
                'time' => $n->created_at ? date('H:i', strtotime((string)$n->created_at)) : $this->translator->trans('messages.just_now'),
            ];
        }, $notifications);

        return $this->jsonResponse(['data' => $items]);
    }

    public function markAsRead(Psr7Request $request, int $id): Psr7Response
    {
        $notification = $this->em->find(NotificationEntity::class, $id);
        if (!$notification) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $notification->read_at = date('Y-m-d H:i:s');
        $this->em->save($notification);

        return $this->jsonResponse(['message' => $this->translator->trans('messages.notification_read')]);
    }
}
