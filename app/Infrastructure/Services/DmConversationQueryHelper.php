<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\DmConversation;
use App\Domain\Entities\DmMessage;
use App\Domain\Entities\DmParticipant;
use App\Domain\Entities\User;
use Throwable;

final class DmConversationQueryHelper
{
    public function getConversations(EntityStoreInterface $em, int $userId, int $limit, int $tenantId, DmAccessValidator $validator): array
    {
        if ($userId <= 0) {
            return [];
        }

        if ($tenantId > 0 && !$validator->isUserInTenant($em, $userId, $tenantId)) {
            return [];
        }

        try {
            $cids = $this->resolveUserConversationIds($em, $userId);
            if (empty($cids)) {
                return [];
            }

            $convs = $this->fetchFilteredConversations($em, $cids, $limit, $tenantId);
            $selectedCids = array_values(array_filter(
                array_map(static fn (DmConversation $c): int => (int)$c->id, $convs),
                static fn (int $id): bool => $id > 0
            ));

            $otherUserByConv = $this->buildOtherUsersMap($em, $selectedCids, $userId);
            [$lastMsgByConv, $unreadCountByConv] = $this->buildMessageStats($em, $selectedCids, $userId);

            return $this->assembleConversationItems($convs, $otherUserByConv, $lastMsgByConv, $unreadCountByConv);
        } catch (Throwable) {
            return [];
        }
    }

    public function findOrCreateConversation(EntityStoreInterface $em, int $user1, int $user2, int $tenantId = 0): int
    {
        $p1List = $em->findBy(DmParticipant::class, ['user_id' => $user1]);
        $cids1 = array_map(static fn (DmParticipant $p): int => (int)$p->conversation_id, $p1List);

        if (!empty($cids1)) {
            $p2List = $em->findBy(DmParticipant::class, [
                'conversation_id' => $cids1,
                'user_id' => $user2,
            ]);
            if (!empty($p2List)) {
                $candidateCids = array_values(array_unique(array_filter(
                    array_map(static fn (DmParticipant $p): int => (int)$p->conversation_id, $p2List),
                    static fn (int $id): bool => $id > 0
                )));
                if (!empty($candidateCids)) {
                    $conversations = $em->findBy(DmConversation::class, ['id' => $candidateCids]);
                    foreach ($conversations as $conv) {
                        $cTenant = (int)($conv->tenant_id ?? 0);
                        if (($tenantId > 0 && $cTenant === $tenantId) || ($tenantId === 0 && $cTenant === 0)) {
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
        $em->save($conv);
        $newCid = (int)($conv->id ?? 0);

        $part1 = new DmParticipant();
        $part1->conversation_id = $newCid;
        $part1->user_id = $user1;
        $em->save($part1);

        $part2 = new DmParticipant();
        $part2->conversation_id = $newCid;
        $part2->user_id = $user2;
        $em->save($part2);

        return $newCid;
    }

    public function getOtherParticipant(EntityStoreInterface $em, int $conversationId, int $currentUserId): array
    {
        $parts = $em->findBy(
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
            $user = $em->find(User::class, $otherUid);
            if ($user instanceof User) {
                $username = (string)$user->username;
                $rawAvatar = trim((string)($user->avatar ?? ''));
                return [
                    'id' => (int)$user->id,
                    'username' => $username,
                    'avatar_url' => $rawAvatar !== '' ? $rawAvatar : '/assets/avatars/default.png',
                ];
            }
        }

        return [
            'id' => 0,
            'username' => __('admin.common.admin_user'),
            'avatar_url' => '/assets/avatars/default.png',
        ];
    }

    private function resolveUserConversationIds(EntityStoreInterface $em, int $userId): array
    {
        $parts = $em->findBy(DmParticipant::class, ['user_id' => $userId]);
        return array_values(array_unique(array_filter(
            array_map(static fn (DmParticipant $p): int => (int)$p->conversation_id, $parts),
            static fn (int $id): bool => $id > 0
        )));
    }

    private function fetchFilteredConversations(EntityStoreInterface $em, array $cids, int $limit, int $tenantId): array
    {
        $safeLimit = max(1, min(50, $limit));
        $convs = $em->findBy(DmConversation::class, ['id' => $cids], ['updated_at' => 'DESC'], $safeLimit);

        if ($tenantId > 0) {
            return array_values(array_filter($convs, static fn (DmConversation $c): bool => (int)($c->tenant_id ?? 0) === $tenantId));
        }

        return array_values(array_filter($convs, static fn (DmConversation $c): bool => (int)($c->tenant_id ?? 0) === 0));
    }

    private function buildOtherUsersMap(EntityStoreInterface $em, array $selectedCids, int $userId): array
    {
        if (empty($selectedCids)) {
            return [];
        }

        $otherParts = $em->findBy(DmParticipant::class, [
            'conversation_id' => $selectedCids,
            'user_id' => ['!=', $userId],
        ]);

        $otherUids = array_values(array_unique(array_filter(
            array_map(static fn (DmParticipant $p): int => (int)$p->user_id, $otherParts),
            static fn (int $id): bool => $id > 0
        )));

        $users = !empty($otherUids) ? $em->findBy(User::class, ['id' => $otherUids]) : [];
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
                $rawAvatar = trim((string)($user->avatar ?? ''));
                $otherUserByConv[$cId] = [
                    'id' => (int)$user->id,
                    'username' => $username,
                    'avatar_url' => $rawAvatar !== '' ? $rawAvatar : '/assets/avatars/default.png',
                ];
            }
        }

        return $otherUserByConv;
    }

    private function buildMessageStats(EntityStoreInterface $em, array $selectedCids, int $userId): array
    {
        if (empty($selectedCids)) {
            return [[], []];
        }

        $allMsgs = $em->findBy(DmMessage::class, ['conversation_id' => $selectedCids], ['id' => 'DESC']);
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

        return [$lastMsgByConv, $unreadCountByConv];
    }

    private function assembleConversationItems(array $convs, array $otherUserByConv, array $lastMsgByConv, array $unreadCountByConv): array
    {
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
    }
}
