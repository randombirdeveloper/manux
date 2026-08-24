<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class AdminDashboardController extends ApiController
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function stats(Psr7Request $request): Psr7Response
    {
        $userCount = count($this->em->findBy(User::class));
        $threadCount = count($this->em->findBy(Thread::class));
        $postCount = count($this->em->findBy(Post::class));

        return $this->jsonResponse([
            'system' => 'Enterprise Forum Framework',
            'version' => '2.0.0-DDD',
            'status' => 'healthy',
            'metrics' => [
                'total_users' => $userCount,
                'total_threads' => $threadCount,
                'total_posts' => $postCount,
            ],
        ]);
    }
}

