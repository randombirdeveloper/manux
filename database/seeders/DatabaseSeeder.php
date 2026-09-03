<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\Badge;
use App\Domain\Entities\Category;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Domain\Entities\NotificationEntity;
use App\Domain\Entities\Permission;
use App\Domain\Entities\Post;
use App\Domain\Entities\Role;
use App\Domain\Entities\RolePermission;
use App\Domain\Entities\Tag;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Exceptions\SeedConfigurationException;

class DatabaseSeeder extends Seeder
{
    public function run(EntityManager $em): void
    {
        $roles = $this->seedRoles($em);
        $permissions = $this->seedPermissions($em);
        $this->seedRolePermissions($em, $roles, $permissions);
        $adminUser = $this->seedAdminUser($em, $roles);
        $testUsers = $this->seedTestUsers($em, $roles);
        $categories = $this->seedDefaultCategories($em);
        $this->seedDefaultTagsAndBadges($em);
        $this->seedTestThreadsAndPosts($em, $adminUser, $testUsers, $categories);
        $this->seedTestConversations($em, $adminUser, $testUsers);
        $this->seedTestNotifications($em, $adminUser);
        $this->seedReputationStore($em);
    }

    private function seedReputationStore(EntityManager $em): void
    {
        $pdo = $em->getConnection()->getPdo();
        $quests = [
            ['seed.quests.reply.name', 'seed.quests.reply.description', '{"event":"post_created","target":3}', 10],
            ['seed.quests.thread.name', 'seed.quests.thread.description', '{"event":"thread_created","target":1}', 8],
            ['seed.quests.vote.name', 'seed.quests.vote.description', '{"event":"vote_cast","target":5}', 6],
        ];
        foreach ($quests as [$name, $description, $criteria, $reward]) {
            $check = $pdo->prepare('SELECT id FROM daily_quests WHERE name = :name LIMIT 1');
            $check?->execute(['name' => $name]);
            if ($check?->fetchColumn() !== false) {
                continue;
            }
            $insert = $pdo->prepare('INSERT INTO daily_quests (name, description, criteria_json, reward_points, is_active, created_at) VALUES (:name, :description, :criteria, :reward, 1, :created_at)');
            $insert?->execute(['name' => $name, 'description' => $description, 'criteria' => $criteria, 'reward' => $reward, 'created_at' => date('Y-m-d H:i:s')]);
        }
        $items = [
            ['seed.shop.profile_frame', 'profile_frame', 100, '{"frame_id":1}'],
            ['seed.shop.special_badge', 'badge', 250, '{"badge_id":1}'],
            ['seed.shop.colored_username', 'username_style', 400, '{"class":"text-brand-400"}'],
            ['seed.shop.hide_ads', 'hide_ads', 600, '{"days":30}'],
        ];
        foreach ($items as [$name, $type, $cost, $config]) {
            $check = $pdo->prepare('SELECT id FROM reputation_shop_items WHERE name = :name LIMIT 1');
            $check?->execute(['name' => $name]);
            if ($check?->fetchColumn() !== false) {
                continue;
            }
            $insert = $pdo->prepare('INSERT INTO reputation_shop_items (name, type, cost, config_json, is_active, created_at) VALUES (:name, :type, :cost, :config, 1, :created_at)');
            $insert?->execute(['name' => $name, 'type' => $type, 'cost' => $cost, 'config' => $config, 'created_at' => date('Y-m-d H:i:s')]);
        }
    }

    private function seedRoles(EntityManager $em): array
    {
        $roleDefs = [
            'super_admin' => [
                'name' => 'seed.roles.super_admin.name',
                'slug' => 'super_admin',
                'code' => 'super_admin',
                'description' => 'seed.roles.super_admin.description',
                'is_system' => true,
                'is_default' => false,
            ],
            'administrator' => [
                'name' => 'seed.roles.administrator.name',
                'slug' => 'admin',
                'code' => 'administrator',
                'description' => 'seed.roles.administrator.description',
                'is_system' => true,
                'is_default' => false,
            ],
            'moderator' => [
                'name' => 'seed.roles.moderator.name',
                'slug' => 'moderator',
                'code' => 'moderator',
                'description' => 'seed.roles.moderator.description',
                'is_system' => true,
                'is_default' => false,
            ],
            'vip' => [
                'name' => 'seed.roles.vip.name',
                'slug' => 'vip',
                'code' => 'vip',
                'description' => 'seed.roles.vip.description',
                'is_system' => false,
                'is_default' => false,
            ],
            'member' => [
                'name' => 'seed.roles.member.name',
                'slug' => 'member',
                'code' => 'member',
                'description' => 'seed.roles.member.description',
                'is_system' => false,
                'is_default' => true,
            ],
            'banned' => [
                'name' => 'seed.roles.banned.name',
                'slug' => 'banned',
                'code' => 'banned',
                'description' => 'seed.roles.banned.description',
                'is_system' => true,
                'is_default' => false,
            ],
            'guest' => [
                'name' => 'seed.roles.guest.name',
                'slug' => 'guest',
                'code' => 'guest',
                'description' => 'seed.roles.guest.description',
                'is_system' => true,
                'is_default' => false,
            ],
        ];

        $translator = new \App\I18n\Translator('tr');
        $roleEntities = [];
        foreach ($roleDefs as $code => $def) {
            $role = $em->findOneBy(Role::class, ['code' => $code])
                ?? $em->findOneBy(Role::class, ['slug' => $def['slug']]);

            $translatedName = $translator->trans($def['name']);
            $translatedDesc = $translator->trans($def['description']);

            if ($role === null) {
                $role = new Role();
                $role->name = $translatedName;
                $role->slug = $def['slug'];
                $role->code = $def['code'];
                $role->description = $translatedDesc;
                $role->is_system = $def['is_system'];
                $role->is_default = $def['is_default'];
                $role->badge = (string)json_encode(['text' => $def['name'], 'css' => 'bg-brand-600 text-white border-brand-600'], JSON_THROW_ON_ERROR);
                $em->persist($role);
            } else {
                $role->name = $translatedName;
                $role->description = $translatedDesc;
                $role->code = $def['code'];
                $role->is_system = $def['is_system'];
                $role->is_default = $def['is_default'];
                $role->badge = (string)json_encode(['text' => $def['name'], 'css' => 'bg-brand-600 text-white border-brand-600'], JSON_THROW_ON_ERROR);
                $em->persist($role);
            }

            $roleEntities[$code] = $role;
        }

        $em->flush();
        return $roleEntities;
    }

    private function seedPermissions(EntityManager $em): array
    {
        $permissionSlugs = [
            'thread.view', 'thread.create', 'thread.edit', 'thread.edit_any', 'thread.delete',
            'thread.delete_any', 'thread.lock', 'thread.pin', 'post.view', 'post.create',
            'post.edit', 'post.edit_any', 'post.delete', 'post.delete_any', 'category.view',
            'category.create', 'category.edit', 'category.delete', 'member.view', 'member.create',
            'member.edit', 'member.delete', 'member.edit_role', 'role.view', 'role.create',
            'role.edit', 'role.delete', 'theme.view', 'theme.customize', 'theme.install',
            'plugin.view', 'plugin.manage', 'language.view', 'language.edit', 'pm.send',
            'pm.view_all', 'moderation.view', 'moderation.act', 'settings.view', 'settings.edit',
            'system.logs', 'system.backups', 'system.admin_access', 'admin.builder', 'admin.themes',
            'admin.plugins', 'admin.languages', 'admin.categories', 'admin.topics', 'admin.members',
            'admin.roles', 'admin.contact', 'admin.social', 'admin.private_messages', 'admin.settings',
        ];

        $entities = [];
        foreach ($permissionSlugs as $slug) {
            $perm = $em->findOneBy(Permission::class, ['slug' => $slug]);
            if ($perm === null) {
                $perm = new Permission();
                $perm->name = 'seed.permissions.' . str_replace('.', '_', $slug);
                $perm->slug = $slug;
                $em->persist($perm);
            } else {
                $perm->name = 'seed.permissions.' . str_replace('.', '_', $slug);
                $em->persist($perm);
            }
            $entities[$slug] = $perm;
        }

        $em->flush();
        return $entities;
    }

    private function seedRolePermissions(EntityManager $em, array $roles, array $permissions): void
    {
        $memberSlugs = ['thread.view', 'thread.create', 'thread.edit', 'thread.delete', 'post.view', 'post.create', 'post.edit', 'post.delete', 'category.view', 'member.view', 'pm.send'];
        $moderatorSlugs = array_merge($memberSlugs, ['thread.edit_any', 'thread.delete_any', 'thread.lock', 'thread.pin', 'post.edit_any', 'post.delete_any', 'moderation.view', 'moderation.act']);

        foreach ($roles as $code => $role) {
            if ($role->id === null) {
                continue;
            }

            foreach ($permissions as $slug => $perm) {
                if ($perm->id === null) {
                    continue;
                }

                $shouldHave = false;
                if ($code === 'super_admin' || $code === 'administrator') {
                    $shouldHave = true;
                } elseif ($code === 'moderator' && in_array($slug, $moderatorSlugs, true)) {
                    $shouldHave = true;
                } elseif ($code === 'member' && in_array($slug, $memberSlugs, true)) {
                    $shouldHave = true;
                }

                if ($shouldHave) {
                    $existing = $em->findOneBy(RolePermission::class, [
                        'role_id' => $role->id,
                        'permission_id' => $perm->id,
                    ]);

                    if ($existing === null) {
                        $rp = new RolePermission();
                        $rp->role_id = $role->id;
                        $rp->permission_id = $perm->id;
                        $em->persist($rp);
                    }
                }
            }
        }

        $em->flush();
    }

    private function seedAdminUser(EntityManager $em, array $roles): User
    {
        $adminUsername = (string)($_ENV['ADMIN_INITIAL_USERNAME'] ?? 'admin');
        $adminEmail = (string)($_ENV['ADMIN_INITIAL_EMAIL'] ?? 'admin@forum.local');
        $admin = $em->findOneBy(User::class, ['username' => $adminUsername])
            ?? $em->findOneBy(User::class, ['email' => $adminEmail]);

        $adminRole = $roles['super_admin'] ?? ($roles['administrator'] ?? null);
        if ($adminRole === null || $adminRole->id === null) {
            throw new SeedConfigurationException('seed.errors.admin_role_missing');
        }

        $roleId = (int)$adminRole->id;

        if ($admin === null) {
            $initialPassword = (string)($_ENV['ADMIN_INITIAL_PASSWORD'] ?? getenv('ADMIN_INITIAL_PASSWORD') ?: 'admin123');
            if (trim($initialPassword) === '') {
                $initialPassword = 'admin123';
            }
            $admin = new User();
            $admin->username = $adminUsername;
            $admin->email = $adminEmail;
            $admin->password_hash = password_hash($initialPassword, PASSWORD_ARGON2ID);
            $admin->role_id = $roleId;
            $admin->reputation = 100;
            $em->persist($admin);
            $em->flush();
        } elseif (($admin->role_id ?? 0) !== $roleId) {
            $admin->role_id = $roleId;
            $em->persist($admin);
            $em->flush();
        }

        return $admin;
    }

    private function seedTestUsers(EntityManager $em, array $roles): array
    {
        $usersData = [
            'moderator' => [
                'username' => 'moderator',
                'email' => 'moderator@forum.local',
                'role' => $roles['moderator'] ?? null,
                'reputation' => 50,
            ],
            'demo' => [
                'username' => 'demo',
                'email' => 'demo@forum.local',
                'role' => $roles['member'] ?? null,
                'reputation' => 20,
            ],
            'ahmet' => [
                'username' => 'ahmet_yilmaz',
                'email' => 'ahmet@forum.local',
                'role' => $roles['member'] ?? null,
                'reputation' => 15,
            ],
        ];

        $userEntities = [];
        foreach ($usersData as $key => $data) {
            $user = $em->findOneBy(User::class, ['username' => $data['username']]);
            if ($user === null) {
                $user = new User();
                $user->username = $data['username'];
                $user->email = $data['email'];
                $user->password_hash = password_hash('password123', PASSWORD_ARGON2ID);
                $user->role_id = $data['role']?->id ? (int)$data['role']->id : 4;
                $user->reputation = $data['reputation'];
                $em->persist($user);
            }
            $userEntities[$key] = $user;
        }
        $em->flush();
        return $userEntities;
    }

    private function seedDefaultCategories(EntityManager $em): array
    {
        $categoriesData = [
            'general' => [
                'name' => 'Genel Tartışma',
                'slug' => 'general-discussion',
                'description' => 'Genel konular, sohbet ve topluluk duyuruları.',
            ],
            'announcements' => [
                'name' => 'Duyurular & Güncellemeler',
                'slug' => 'announcements',
                'description' => 'Sistem güncellemeleri, sürüm notları ve resmi duyurular.',
            ],
            'tech' => [
                'name' => 'Yazılım & Teknoloji',
                'slug' => 'software-tech',
                'description' => 'Yazılım geliştirme, veritabanı, sunucu ve teknoloji başlıkları.',
            ],
            'help' => [
                'name' => 'Yardım & Destek',
                'slug' => 'help-support',
                'description' => 'Kullanıcılardan gelen sorular, sorun giderme ve teknik destek.',
            ],
        ];

        $categoryEntities = [];
        foreach ($categoriesData as $key => $data) {
            $cat = $em->findOneBy(Category::class, ['slug' => $data['slug']]);
            if ($cat === null) {
                $cat = new Category();
                $cat->name = $data['name'];
                $cat->slug = $data['slug'];
                $cat->description = $data['description'];
                $em->persist($cat);
            } else {
                $cat->name = $data['name'];
                $cat->description = $data['description'];
                $em->persist($cat);
            }
            $categoryEntities[$key] = $cat;
        }
        $em->flush();
        return $categoryEntities;
    }

    private function seedDefaultTagsAndBadges(EntityManager $em): void
    {
        $existingTag = $em->findOneBy(Tag::class, ['slug' => 'general']);
        if ($existingTag === null) {
            $tag = new Tag();
            $tag->name = 'Genel';
            $tag->slug = 'general';
            $tag->color = '#3b82f6';
            $em->persist($tag);
        } else {
            $existingTag->name = 'Genel';
            $em->persist($existingTag);
        }

        $existingBadge = $em->findOneBy(Badge::class, ['name' => 'seed.badges.pioneer.name']);
        if ($existingBadge === null) {
            $badge = new Badge();
            $badge->name = 'seed.badges.pioneer.name';
            $badge->description = 'seed.badges.pioneer.description';
            $badge->min_reputation = 100;
            $em->persist($badge);
        } else {
            $existingBadge->description = 'seed.badges.pioneer.description';
            $em->persist($existingBadge);
        }

        $em->flush();
    }

    private function seedTestThreadsAndPosts(EntityManager $em, User $admin, array $testUsers, array $categories): void
    {
        $generalCat = $categories['general'] ?? reset($categories);
        $announcementsCat = $categories['announcements'] ?? reset($categories);
        $techCat = $categories['tech'] ?? reset($categories);

        $threadsData = [
            [
                'title' => 'Manux Forum Platformuna Hoş Geldiniz!',
                'slug' => 'manux-forum-platformuna-hos-geldiniz',
                'category_id' => (int)$announcementsCat->id,
                'user_id' => (int)$admin->id,
                'content' => 'Merhaba değerli üyeler, Manux modern ve yüksek performanslı forum yazılımına hoş geldiniz! Sistem üzerindeki tüm güncellemeleri bu alandan takip edebilirsiniz.',
                'is_pinned' => true,
                'is_locked' => false,
                'views' => 142,
                'posts' => [
                    [
                        'user_id' => (int)($testUsers['moderator']->id ?? $admin->id),
                        'content' => 'Yeni platform hayırlı olsun! Arayüz ve hız gerçekten çok başarılı.',
                    ],
                    [
                        'user_id' => (int)($testUsers['demo']->id ?? $admin->id),
                        'content' => 'Harika bir çalışma olmuş, geliştirici ekibin eline sağlık.',
                    ],
                ],
            ],
            [
                'title' => 'MariaDB & PostgreSQL Veritabanı Mimarisi',
                'slug' => 'mariadb-postgresql-veritabani-mimarisi',
                'category_id' => (int)$techCat->id,
                'user_id' => (int)($testUsers['moderator']->id ?? $admin->id),
                'content' => 'Sistemimizde MariaDB, PostgreSQL ve SQLite destekleyen tam OOP tabanlı veritabanı sürücüsü ve ORM yapısı kullanılmaktadır.',
                'is_pinned' => false,
                'is_locked' => false,
                'views' => 89,
                'posts' => [
                    [
                        'user_id' => (int)$admin->id,
                        'content' => 'Entity Store ve Repository deseni sayesinde veritabanı geçişleri tamamen şeffaf hale getirildi.',
                    ],
                    [
                        'user_id' => (int)($testUsers['ahmet']->id ?? $admin->id),
                        'content' => 'Performans testleri ve indeksleme optimizasyonları oldukça etkileyici.',
                    ],
                ],
            ],
            [
                'title' => 'Topluluk Kuralları ve Genel Bilgilendirme',
                'slug' => 'topluluk-kurallari-ve-genel-bilgilendirme',
                'category_id' => (int)$generalCat->id,
                'user_id' => (int)$admin->id,
                'content' => 'Lütfen forum içerisinde saygılı ve topluluk kurallarına uygun bir iletişim dili kullanmaya özen gösteriniz.',
                'is_pinned' => true,
                'is_locked' => true,
                'views' => 215,
                'posts' => [],
            ],
        ];

        foreach ($threadsData as $tData) {
            $thread = $em->findOneBy(Thread::class, ['slug' => $tData['slug']]);
            if ($thread === null) {
                $thread = new Thread();
                $thread->title = $tData['title'];
                $thread->slug = $tData['slug'];
                $thread->category_id = $tData['category_id'];
                $thread->user_id = $tData['user_id'];
                $thread->content = $tData['content'];
                $thread->is_pinned = $tData['is_pinned'];
                $thread->is_locked = $tData['is_locked'];
                $thread->views = $tData['views'];
                $em->persist($thread);
                $em->flush();

                $op = new Post();
                $op->thread_id = (int)$thread->id;
                $op->user_id = $tData['user_id'];
                $op->content = $tData['content'];
                $em->persist($op);

                foreach ($tData['posts'] as $pData) {
                    $reply = new Post();
                    $reply->thread_id = (int)$thread->id;
                    $reply->user_id = $pData['user_id'];
                    $reply->content = $pData['content'];
                    $em->persist($reply);
                }
            }
        }
        $em->flush();
    }

    private function seedTestConversations(EntityManager $em, User $admin, array $testUsers): void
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
            }
        }
        $em->flush();
    }

    private function seedTestNotifications(EntityManager $em, User $admin): void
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
