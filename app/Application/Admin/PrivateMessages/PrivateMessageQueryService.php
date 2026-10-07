<?php

declare(strict_types=1);

namespace App\Application\Admin\PrivateMessages;

use App\Domain\Entities\ConversationMessage;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;

final class PrivateMessageQueryService
{
    public function __construct(
        private readonly ConversationMessageRepositoryInterface $messages,
        private readonly UserRepositoryInterface $users
    ) {
    }

    public function getPaginatedMessages(int $page, int $perPage): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $dbMessages = $this->messages->findBy([], ['id' => 'DESC'], $perPage, $offset);

        $senderIds = [];
        foreach ($dbMessages as $msg) {
            if ($msg instanceof ConversationMessage && !empty($msg->sender_id)) {
                $senderIds[] = (int)$msg->sender_id;
            }
        }

        $userMap = [];
        if (!empty($senderIds)) {
            $uniqueIds = array_unique($senderIds);
            foreach ($uniqueIds as $uid) {
                $user = $this->users->find($uid);
                if ($user instanceof User) {
                    $userMap[$uid] = $user->username;
                }
            }
        }

        $items = [];
        foreach ($dbMessages as $msg) {
            if ($msg instanceof ConversationMessage) {
                $senderName = $userMap[$msg->sender_id] ?? ('User #' . $msg->sender_id);
                $items[] = [
                    'id' => $msg->id,
                    'sender' => $senderName,
                    'body' => mb_strimwidth((string)$msg->message, 0, 80, '...'),
                    'created_at' => $msg->created_at,
                    'read_at' => $msg->read_at,
                ];
            }
        }

        return [
            'items' => $items,
            'raw' => $dbMessages,
        ];
    }

    public function getStats(array $rawMessages): array
    {
        $total = count($rawMessages);
        $read = count(array_filter($rawMessages, fn ($m) => $m instanceof ConversationMessage && !empty($m->read_at)));
        $unread = $total - $read;

        return [
            'total' => $total,
            'read' => $read,
            'unread' => $unread,
        ];
    }

    public function getMessage(int $id): ?ConversationMessage
    {
        $msg = $this->messages->find($id);
        return $msg instanceof ConversationMessage ? $msg : null;
    }

    public function getSender(int $senderId): ?User
    {
        $user = $this->users->find($senderId);
        return $user instanceof User ? $user : null;
    }
}
