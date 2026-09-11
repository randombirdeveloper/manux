<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\DmConversation;
use App\Domain\Entities\DmMessage;
use App\Domain\Entities\DmParticipant;
use App\Domain\Entities\TenantMembership;
use App\Domain\Entities\User;
use App\Domain\Entities\UserBlock;
use App\Security\XssFilter;
use Throwable;

class DefaultDirectMessageManager implements DirectMessageManagerInterface
{
    private EntityStoreInterface $em;
    private ?RealtimeStreamProviderInterface $streamProvider;

    public function __construct(
        ?Connection $connection = null,
        ?RealtimeStreamProviderInterface $streamProvider = null,
        ?EntityStoreInterface $em = null
    ) {
        if ($em !== null) {
            $this->em = $em;
        } elseif ($connection !== null) {
            $this->em = new EntityManager($connection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        } else {
            $this->em = new EntityManager();
        }
        $this->streamProvider = $streamProvider ?? (function_exists('app') && app()->has(RealtimeStreamProviderInterface::class) ? app(RealtimeStreamProviderInterface::class) : null);
    }

    public function getConversations(int $userId, int $limit = 20, int $tenantId = 0): array
    {
        if ($userId <= 0) {
            return [];
        }

        if ($tenantId > 0 && !$this->isUserInTenant($userId, $tenantId)) {
            return [];
        }

        try {
            $parts = $this->em->findBy(DmParticipant::class, ['user_id' => $userId]);
            $cids = array_values(array_unique(array_filter(
                array_map(static fn(DmParticipant $p): int => (int)$p->conversation_id, $parts),
                static fn(int $id): bool => $id > 0
            )));

            if (empty($cids)) {
                return [];
            }

            $safeLimit = max(1, min(50, $limit));

            $convs = $this->em->findBy(
                DmConversation::class,
                ['id' => $cids],
                ['updated_at' => 'DESC'],
                $safeLimit
            );

            if ($tenantId > 0) {
                $convs = array_values(array_filter($convs, static function (DmConversation $c) use ($tenantId): bool {
                    $convTenant = (int)($c->tenant_id ?? 0);
                    return $convTenant === $tenantId;
                }));
            } else {
                $convs = array_values(array_filter($convs, static function (DmConversation $c): bool {
                    $convTenant = (int)($c->tenant_id ?? 0);
                    return $convTenant === 0;
                }));
            }

            $selectedCids = array_values(array_filter(
                array_map(static fn(DmConversation $c): int => (int)$c->id, $convs),
                static fn(int $id): bool => $id > 0
            ));

            $otherParts = !empty($selectedCids)
                ? $this->em->findBy(DmParticipant::class, [
                    'conversation_id' => $selectedCids,
                    'user_id' => ['!=', $userId],
                ])
                : [];

            $otherUids = array_values(array_unique(array_filter(
                array_map(static fn(DmParticipant $p): int => (int)$p->user_id, $otherParts),
                static fn(int $id): bool => $id > 0
            )));

            $users = !empty($otherUids)
                ? $this->em->findBy(User::class, ['id' => $otherUids])
                : [];

            $usersById = [];
            foreach ($users as $u) {
                if ($u instanceof User) {
                    $usersById[(int)$u->id] = $u;
                }
            }

            $otherUserByConv = [];
            foreach ($otherParts as $p) {
                $cId = (int)$p->conversation_id;
                $pUid = (int)$p->user_id;
                if (!isset($otherUserByConv[$cId]) && isset($usersById[$pUid])) {
                    $user = $usersById[$pUid];
                    $username = (string)$user->username;
                    $otherUserByConv[$cId] = [
                        'id' => (int)$user->id,
                        'username' => $username,
                        'avatar_url' => '/assets/avatars/' . urlencode($username) . '.png',
                    ];
                }
            }

            $allMsgs = !empty($selectedCids)
                ? $this->em->findBy(
                    DmMessage::class,
                    ['conversation_id' => $selectedCids],
                    ['id' => 'DESC']
                )
                : [];

            $lastMsgByConv = [];
            $unreadCountByConv = [];
            foreach ($allMsgs as $m) {
                if ($m instanceof DmMessage) {
                    $cId = (int)$m->conversation_id;
                    if (!isset($lastMsgByConv[$cId])) {
                        $lastMsgByConv[$cId] = $m;
                    }
                    if ((int)$m->sender_id !== $userId && (int)$m->is_read === 0) {
                        $unreadCountByConv[$cId] = ($unreadCountByConv[$cId] ?? 0) + 1;
                    }
                }
            }

            $conversations = [];
            $defaultUsername = (string)__('admin.common.admin_user');
            foreach ($convs as $conv) {
                $cId = (int)$conv->id;
                $otherUser = $otherUserByConv[$cId] ?? [
                    'id' => 0,
                    'username' => $defaultUsername,
                    'avatar_url' => '/assets/avatars/default.png',
                ];
                $lastMsg = $lastMsgByConv[$cId] ?? null;

                $conversations[] = [
                    'id' => $cId,
                    'title' => (string)($conv->title !== '' ? $conv->title : $otherUser['username']),
                    'last_message' => (string)($lastMsg?->body ?? ''),
                    'updated_at' => (string)$conv->updated_at,
                    'recipient' => $otherUser,
                    'unread_count' => $unreadCountByConv[$cId] ?? 0,
                ];
            }

            return $conversations;
        } catch (Throwable) {
            return [];
        }
    }

    public function getMessages(int $conversationId, int $userId, int $limit = 50, int $tenantId = 0): array
    {
        if ($conversationId <= 0 || $userId <= 0) {
            return [];
        }

        if (!$this->isParticipant($conversationId, $userId)) {
            return [];
        }

        if (!$this->isTenantAllowed($conversationId, $tenantId)) {
            return [];
        }

        try {
            $safeLimit = max(1, min(100, $limit));

            $rows = $this->em->findBy(
                DmMessage::class,
                ['conversation_id' => $conversationId],
                ['id' => 'ASC'],
                $safeLimit
            );

            $messages = [];
            foreach ($rows as $row) {
                $senderId = (int)$row->sender_id;
                $messages[] = [
                    'id' => (int)$row->id,
                    'sender_id' => $senderId,
                    'body' => (string)$row->body,
                    'created_at' => (string)$row->created_at,
                    'is_read' => (bool)$row->is_read,
                    'is_mine' => $senderId === $userId,
                ];
            }

            return $messages;
        } catch (Throwable) {
            return [];
        }
    }

    public function sendMessage(int $senderId, int $recipientId, int $conversationId, string $content, int $tenantId = 0): array
    {
        if ($senderId <= 0) {
            return ['error' => 'errors.unauthorized'];
        }

        if ($senderId === $recipientId) {
            return ['error' => 'plugins.direct_message.cannot_message_self'];
        }

        if ($recipientId > 0 && $this->isBlockedBetween($senderId, $recipientId)) {
            return ['error' => 'plugins.direct_message.user_blocked'];
        }

        if ($conversationId > 0) {
            if (!$this->isParticipant($conversationId, $senderId)) {
                return ['error' => 'plugins.direct_message.unauthorized'];
            }

            if (!$this->isTenantAllowed($conversationId, $tenantId)) {
                return ['error' => 'plugins.direct_message.unauthorized'];
            }

            if ($recipientId <= 0) {
                $other = $this->getOtherParticipant($conversationId, $senderId);
                $targetId = (int)($other['id'] ?? 0);
                if ($targetId > 0 && $this->isBlockedBetween($senderId, $targetId)) {
                    return ['error' => 'plugins.direct_message.user_blocked'];
                }
            }
        }

        try {
            if ($conversationId <= 0 && $recipientId > 0) {
                if ($tenantId > 0 && (!$this->isUserInTenant($senderId, $tenantId) || !$this->isUserInTenant($recipientId, $tenantId))) {
                    return ['error' => 'plugins.direct_message.unauthorized'];
                }

                $conversationId = $this->findOrCreateConversation($senderId, $recipientId, $tenantId);
            }

            if ($conversationId <= 0) {
                return ['error' => 'plugins.direct_message.recipient_not_found'];
            }

            $cleanText = XssFilter::sanitize($content);
            $now = date('Y-m-d H:i:s');

            $msg = new DmMessage();
            $msg->conversation_id = $conversationId;
            $msg->sender_id = $senderId;
            $msg->body = $cleanText;
            $msg->is_read = 0;
            $msg->created_at = $now;

            $this->em->save($msg);
            $msgId = (int)($msg->id ?? 0);

            $this->em->updateWhere(DmConversation::class, ['updated_at' => $now], ['id' => $conversationId]);

            if ($this->streamProvider !== null) {
                $this->streamProvider->broadcastEvent("dm_{$conversationId}", 'new_dm', [
                    'message_id' => $msgId,
                    'sender_id' => $senderId,
                    'conversation_id' => $conversationId,
                    'body' => $cleanText,
                    'created_at' => $now,
                ]);
            }

            return [
                'message_id' => $msgId,
                'conversation_id' => $conversationId,
                'body' => $cleanText,
                'created_at' => $now,
            ];
        } catch (Throwable) {
            return ['error' => 'errors.internal_error'];
        }
    }

    public function markAsRead(int $conversationId, int $userId, int $tenantId = 0): bool
    {
        if ($conversationId <= 0 || $userId <= 0) {
            return false;
        }

        if (!$this->isParticipant($conversationId, $userId)) {
            return false;
        }

        if (!$this->isTenantAllowed($conversationId, $tenantId)) {
            return false;
        }

        try {
            $updated = $this->em->updateWhere(
                DmMessage::class,
                ['is_read' => 1],
                [
                    'conversation_id' => $conversationId,
                    'sender_id' => ['!=', $userId],
                ]
            );
            return $updated >= 0;
        } catch (Throwable) {
            return false;
        }
    }

    public function isParticipant(int $conversationId, int $userId): bool
    {
        if ($conversationId <= 0 || $userId <= 0) {
            return false;
        }

        return $this->em->exists(DmParticipant::class, [
            'conversation_id' => $conversationId,
            'user_id' => $userId,
        ]);
    }

    public function isBlockedBetween(int $userId1, int $userId2): bool
    {
        if ($userId1 <= 0 || $userId2 <= 0) {
            return false;
        }

        return $this->em->exists(UserBlock::class, [
            'blocker_id' => $userId1,
            'blocked_id' => $userId2,
        ]) || $this->em->exists(UserBlock::class, [
            'blocker_id' => $userId2,
            'blocked_id' => $userId1,
        ]);
    }

    public function isTenantAllowed(int $conversationId, int $tenantId): bool
    {
        if ($conversationId <= 0) {
            return false;
        }

        $conv = $this->em->find(DmConversation::class, $conversationId);
        if (!$conv instanceof DmConversation) {
            return false;
        }

        $convTenant = (int)($conv->tenant_id ?? 0);
        if ($tenantId <= 0) {
            return $convTenant === 0;
        }

        return $convTenant === $tenantId;
    }

    public function isUserInTenant(int $userId, int $tenantId): bool
    {
        if ($tenantId <= 0 || $userId <= 0) {
            return true;
        }

        if ($this->em->count(TenantMembership::class, ['tenant_id' => $tenantId]) === 0) {
            return true;
        }

        return $this->em->exists(TenantMembership::class, [
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'status' => 'active',
        ]);
    }

    private function findOrCreateConversation(int $user1, int $user2, int $tenantId = 0): int
    {
        $p1List = $this->em->findBy(DmParticipant::class, ['user_id' => $user1]);
        $cids1 = array_map(static fn(DmParticipant $p): int => (int)$p->conversation_id, $p1List);

        if (!empty($cids1)) {
            $p2List = $this->em->findBy(DmParticipant::class, [
                'conversation_id' => $cids1,
                'user_id' => $user2,
            ]);
            if (!empty($p2List)) {
                $candidateCids = array_values(array_unique(array_filter(
                    array_map(static fn(DmParticipant $p): int => (int)$p->conversation_id, $p2List),
                    static fn(int $id): bool => $id > 0
                )));
                if (!empty($candidateCids)) {
                    $conversations = $this->em->findBy(DmConversation::class, [
                        'id' => $candidateCids,
                    ]);
                    foreach ($conversations as $conv) {
                        $cTenant = (int)($conv->tenant_id ?? 0);
                        if ($tenantId > 0 && $cTenant === $tenantId) {
                            return (int)$conv->id;
                        }
                        if ($tenantId === 0 && $cTenant === 0) {
                            return (int)$conv->id;
                        }
                    }
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $conv = new DmConversation();
        $conv->title = '';
        $conv->tenant_id = $tenantId;
        $conv->created_at = $now;
        $conv->updated_at = $now;
        $this->em->save($conv);
        $newCid = (int)($conv->id ?? 0);

        $part1 = new DmParticipant();
        $part1->conversation_id = $newCid;
        $part1->user_id = $user1;
        $this->em->save($part1);

        $part2 = new DmParticipant();
        $part2->conversation_id = $newCid;
        $part2->user_id = $user2;
        $this->em->save($part2);

        return $newCid;
    }

    private function getOtherParticipant(int $conversationId, int $currentUserId): array
    {
        $parts = $this->em->findBy(
            DmParticipant::class,
            [
                'conversation_id' => $conversationId,
                'user_id' => ['!=', $currentUserId],
            ],
            [],
            1
        );

        if (!empty($parts)) {
            $otherUid = (int)$parts[0]->user_id;
            $user = $this->em->find(User::class, $otherUid);
            if ($user instanceof User) {
                $username = (string)$user->username;
                return [
                    'id' => (int)$user->id,
                    'username' => $username,
                    'avatar_url' => '/assets/avatars/' . urlencode($username) . '.png',
                ];
            }
        }

        return [
            'id' => 0,
            'username' => __('admin.common.admin_user'),
            'avatar_url' => '/assets/avatars/default.png',
        ];
    }
}
