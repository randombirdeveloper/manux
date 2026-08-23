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

        $items = array_map(function (NotificationEntity $n) {
            return [
                'id' => $n->id,
                'user_id' => $n->user_id,
                'type' => $n->type,
                'data' => json_decode($n->data, true) ?? [],
                'read_at' => $n->read_at,
                'created_at' => $n->created_at,
            ];
        }, $notifications);

        return $this->jsonResponse(['data' => $items]);
    }

    public function markAsRead(Psr7Request $request, int $id): Psr7Response
    {
        /** @var NotificationEntity|null $notification */
        $notification = $this->em->find(NotificationEntity::class, $id);
        if (!$notification) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $notification->read_at = date('Y-m-d H:i:s');
        $this->em->save($notification);

        return $this->jsonResponse(['message' => $this->translator->trans('messages.notification_read')]);
    }
}
