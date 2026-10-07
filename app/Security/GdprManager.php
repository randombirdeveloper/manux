<?php

declare(strict_types=1);

namespace App\Security;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;

class GdprManager
{
    private EntityStoreInterface $em;

    public function __construct(EntityStoreInterface $em)
    {
        $this->em = $em;
    }

    public function exportUserData(int $userId): array
    {
        $user = $this->em->find(User::class, $userId);
        if (!$user instanceof User) {
            return [];
        }

        $threads = $this->em->findBy(Thread::class, ['user_id' => $userId]);
        $posts = $this->em->findBy(Post::class, ['user_id' => $userId]);

        return [
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'created_at' => $user->created_at,
            ],
            'threads' => array_map(fn (Thread $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'content' => $t->content,
                'created_at' => $t->created_at,
            ], $threads),
            'posts' => array_map(fn (Post $p) => [
                'id' => $p->id,
                'thread_id' => $p->thread_id,
                'content' => $p->content,
                'created_at' => $p->created_at,
            ], $posts),
        ];
    }

    public function anonymizeUser(int $userId): bool
    {
        $user = $this->em->find(User::class, $userId);
        if (!$user instanceof User) {
            return false;
        }

        $user->username = "anonymized_user_{$userId}";
        $user->email = "deleted_{$userId}@anonymized.local";
        $user->password_hash = '$2y$10$anonymizedpasswordhashstringhere';
        $this->em->save($user);

        return true;
    }
}
