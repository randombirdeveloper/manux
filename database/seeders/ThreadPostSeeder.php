<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;

class ThreadPostSeeder extends Seeder
{
    public function run(EntityManager $em): void
    {
        $admin = $em->findOneBy(User::class, ['username' => 'admin']);
        if ($admin === null) {
            return;
        }
        $categorySeeder = new CategorySeeder();
        $categories = $categorySeeder->seedDefaultCategories($em);
        $rolePermissionSeeder = new RolePermissionSeeder();
        $roles = $rolePermissionSeeder->seedRoles($em);
        $userSeeder = new UserSeeder();
        $testUsers = $userSeeder->seedTestUsers($em, $roles);

        $this->seedTestThreadsAndPosts($em, $admin, $testUsers, $categories);
    }

    public function seedTestThreadsAndPosts(EntityManager $em, User $admin, array $testUsers, array $categories): void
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
}
