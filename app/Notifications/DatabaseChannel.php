<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Domain\Entities\NotificationEntity;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;

class DatabaseChannel
{
    private ?NotificationRepositoryInterface $notifications;

    public function __construct(?NotificationRepositoryInterface $notifications = null)
    {
        $this->notifications = $notifications ?? (function_exists('app') && app()->has(NotificationRepositoryInterface::class) ? app(NotificationRepositoryInterface::class) : null);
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
        if ($this->notifications !== null) {
            $this->notifications->save($entity);
        }

        return $entity;
    }
}
