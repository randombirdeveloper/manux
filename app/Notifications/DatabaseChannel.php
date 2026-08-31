<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\NotificationEntity;

class DatabaseChannel
{
    private ?EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function send(int $userId, string|Notification $type, ?array $data = null): NotificationEntity
    {
        $entity = new NotificationEntity();
        $entity->user_id = $userId;
        if ($type instanceof Notification) {
            $entity->type = get_class($type);
            $entity->data = (string)json_encode($type->toDatabase((object)['id' => $userId]), JSON_UNESCAPED_UNICODE);
        } else {
            $entity->type = $type;
            $entity->data = (string)json_encode($data ?? [], JSON_UNESCAPED_UNICODE);
        }
        $entity->created_at = date('Y-m-d H:i:s');
        if ($this->em !== null) {
            $this->em->save($entity);
        }

        return $entity;
    }

}

