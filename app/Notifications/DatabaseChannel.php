<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Database\EntityManager;
use App\Domain\Entities\NotificationEntity;

class DatabaseChannel
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function send(int $userId, string $type, array $data): NotificationEntity
    {
        $entity = new NotificationEntity();
        $entity->user_id = $userId;
        $entity->type = $type;
        $entity->data = json_encode($data, JSON_UNESCAPED_UNICODE);
        $entity->created_at = date('Y-m-d H:i:s');
        $this->em->save($entity);

        return $entity;
    }
}
