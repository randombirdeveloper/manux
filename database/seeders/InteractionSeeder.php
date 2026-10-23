<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Domain\Entities\NotificationEntity;
use App\Domain\Entities\User;

class InteractionSeeder extends Seeder
{
    public function run(EntityManager $em): void
    {
        $admin = $em->findOneBy(User::class, ['username' => 'admin']);
        if ($admin === null) {
            return;
        }
        $rolePermissionSeeder = new RolePermissionSeeder();
        $roles = $rolePermissionSeeder->seedRoles($em);
        $userSeeder = new UserSeeder();
        $testUsers = $userSeeder->seedTestUsers($em, $roles);

        $this->seedTestConversations($em, $admin, $testUsers);
        $this->seedTestNotifications($em, $admin);
    }

    public function seedTestConversations(EntityManager $em, User $admin, array $testUsers): void
    {
        $modId = (int)($testUsers['moderator']->id ?? 2);
        $demoId = (int)($testUsers['demo']->id ?? 3);
        $adminIds = array_unique([(int)$admin->id, 1]);

        foreach ($adminIds as $adminId) {
            $conversationsData = [
                [
                    'title' => 'Sistem Hoş Geldiniz Bilgilendirmesi',
                    'creator_id' => $adminId,
                    'messages' => [
                        [
                            'sender_id' => $modId,
                            'message' => 'Merhaba Sayın Yönetici, yeni forum kurulumu başarıyla tamamlandı. Moderasyon paneli erişimlerimiz kontrol edildi.',
                        ],
                        [
                            'sender_id' => $adminId,
                            'message' => 'Harika haber! Herhangi bir izin veya yetkilendirme sorunu yaşarsanız doğrudan bildirebilirsiniz.',
                        ],
                    ],
                ],
                [
                    'title' => 'İki Faktörlü Doğrulama Desteği',
                    'creator_id' => $adminId,
                    'messages' => [
                        [
                            'sender_id' => $demoId,
                            'message' => 'Merhaba Admin, hesabımda 2FA aktifleştirmek istiyorum, rehber dokümanına nereden ulaşabilirim?',
                        ],
                        [
                            'sender_id' => $adminId,
                            'message' => 'Kullanıcı profilinizden Güvenlik sekmesine girerek 2FA kurulumunu 1 dakika içinde tamamlayabilirsiniz.',
                        ],
                    ],
                ],
            ];

            foreach ($conversationsData as $cData) {
                $conv = $em->findOneBy(Conversation::class, ['title' => $cData['title'], 'creator_id' => $cData['creator_id']]);
                if ($conv === null) {
                    $conv = new Conversation();
                    $conv->title = $cData['title'];
                    $conv->creator_id = $cData['creator_id'];
                    $em->persist($conv);
                    $em->flush();

                    foreach ($cData['messages'] as $mData) {
                        $msg = new ConversationMessage();
                        $msg->conversation_id = (int)$conv->id;
                        $msg->sender_id = $mData['sender_id'];
                        $msg->message = $mData['message'];
                        $msg->is_read = false;
                        $em->persist($msg);
                    }
                }

                $dmConv = $em->findOneBy(\App\Domain\Entities\DmConversation::class, ['title' => $cData['title']]);
                if ($dmConv === null) {
                    $dmConv = new \App\Domain\Entities\DmConversation();
                    $dmConv->title = $cData['title'];
                    $dmConv->tenant_id = 0;
                    $dmConv->created_at = date('Y-m-d H:i:s');
                    $dmConv->updated_at = date('Y-m-d H:i:s');
                    $em->persist($dmConv);
                    $em->flush();

                    $participantIds = array_values(array_unique(array_map(
                        static fn (array $m): int => (int)$m['sender_id'],
                        $cData['messages']
                    )));
                    foreach ($participantIds as $pUid) {
                        $dmPart = new \App\Domain\Entities\DmParticipant();
                        $dmPart->conversation_id = (int)$dmConv->id;
                        $dmPart->user_id = $pUid;
                        $em->persist($dmPart);
                    }

                    foreach ($cData['messages'] as $mData) {
                        $dmMsg = new \App\Domain\Entities\DmMessage();
                        $dmMsg->conversation_id = (int)$dmConv->id;
                        $dmMsg->sender_id = (int)$mData['sender_id'];
                        $dmMsg->body = (string)$mData['message'];
                        $dmMsg->is_read = 0;
                        $dmMsg->created_at = date('Y-m-d H:i:s');
                        $em->persist($dmMsg);
                    }
                }
            }
        }
        $em->flush();
    }

    public function seedTestNotifications(EntityManager $em, User $admin): void
    {
        $adminIds = array_unique([(int)$admin->id, 1]);

        foreach ($adminIds as $adminId) {
            $notificationsData = [
                [
                    'user_id' => $adminId,
                    'type' => 'thread_reply',
                    'data' => json_encode([
                        'title' => 'Konunuza Yeni Yanıt',
                        'message' => 'moderator kullanıcısı Manux Forum Hoş Geldiniz konusuna yanıt yazdı.',
                        'icon' => 'fa-comment',
                        'color' => 'text-brand-400',
                        'bg' => 'bg-brand-500/15',
                        'source_type' => 'user',
                    ], JSON_UNESCAPED_UNICODE),
                ],
                [
                    'user_id' => $adminId,
                    'type' => 'system_update',
                    'data' => json_encode([
                        'title' => 'Sistem Güncellemesi',
                        'message' => 'Veritabanı migration ve tohumlama (seeding) işlemleri tamamlandı.',
                        'icon' => 'fa-database',
                        'color' => 'text-emerald-400',
                        'bg' => 'bg-emerald-500/15',
                        'source_type' => 'system',
                    ], JSON_UNESCAPED_UNICODE),
                ],
                [
                    'user_id' => $adminId,
                    'type' => 'private_message',
                    'data' => json_encode([
                        'title' => 'Yeni Özel Mesaj',
                        'message' => 'demo kullanıcısından yeni bir özel mesajınız var.',
                        'icon' => 'fa-envelope',
                        'color' => 'text-indigo-400',
                        'bg' => 'bg-indigo-500/15',
                        'source_type' => 'user',
                    ], JSON_UNESCAPED_UNICODE),
                ],
            ];

            foreach ($notificationsData as $nData) {
                $existing = $em->findOneBy(NotificationEntity::class, ['user_id' => $nData['user_id'], 'type' => $nData['type']]);
                if ($existing === null) {
                    $n = new NotificationEntity();
                    $n->user_id = $nData['user_id'];
                    $n->type = $nData['type'];
                    $n->data = $nData['data'];
                    $em->persist($n);
                }
            }
        }
        $em->flush();
    }
}
