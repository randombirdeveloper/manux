<?php

declare(strict_types=1);

namespace Tests\Integration\SocialSystem;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Infrastructure\Persistence\EntityManagerUserFollowRepository;
use App\Services\FollowerNotificationService;
use PHPUnit\Framework\TestCase;

final class FollowerNotificationTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private FollowerNotificationService $service;
    private EntityManagerUserFollowRepository $followRepo;
    private EntityManagerNotificationRepository $notificationRepo;
    private EntityManagerThreadRepository $threadRepo;
    private EntityManagerUserRepository $userRepo;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->followRepo = new EntityManagerUserFollowRepository($this->em);
        $this->notificationRepo = new EntityManagerNotificationRepository($this->em);
        $this->threadRepo = new EntityManagerThreadRepository($this->em);
        $this->userRepo = new EntityManagerUserRepository($this->em);
        $translator = new Translator();

        $this->service = new FollowerNotificationService(
            $this->followRepo,
            $this->userRepo,
            $this->threadRepo,
            $this->notificationRepo,
            $translator
        );

        $this->seedData();
    }

    private function seedData(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, created_at, updated_at) VALUES
            (1, 'influencer', 'inf@example.com', 'h1', 1, datetime('now'), datetime('now')),
            (2, 'follower_one', 'f1@example.com', 'h2', 1, datetime('now'), datetime('now')),
            (3, 'follower_two', 'f2@example.com', 'h3', 1, datetime('now'), datetime('now')),
            (4, 'bystander', 'by@example.com', 'h4', 1, datetime('now'), datetime('now'))");

        $this->followRepo->follow(2, 1);
        $this->followRepo->follow(3, 1);

        $thread = new Thread();
        $thread->id = 10;
        $thread->user_id = 1;
        $thread->category_id = 1;
        $thread->title = 'Exciting Announcement';
        $thread->slug = 'exciting-announcement';
        $this->threadRepo->save($thread);
    }

    public function testFollowersReceiveThreadNotification(): void
    {
        $this->service->notifyFollowersAboutThread(1, 10, 'Exciting Announcement');

        $notifsF1 = $this->notificationRepo->findUnreadByUser(2);
        $this->assertCount(1, $notifsF1);
        $this->assertSame('new_thread_from_followed', $notifsF1[0]->type);

        $notifsF2 = $this->notificationRepo->findUnreadByUser(3);
        $this->assertCount(1, $notifsF2);
        $this->assertSame('new_thread_from_followed', $notifsF2[0]->type);

        $notifsBystander = $this->notificationRepo->findUnreadByUser(4);
        $this->assertCount(0, $notifsBystander);

        $notifsInfluencer = $this->notificationRepo->findUnreadByUser(1);
        $this->assertCount(0, $notifsInfluencer);
    }

    public function testFollowersReceivePostNotification(): void
    {
        $this->service->notifyFollowersAboutPost(1, 10, 101);

        $notifsF1 = $this->notificationRepo->findUnreadByUser(2);
        $this->assertCount(1, $notifsF1);
        $this->assertSame('new_post_from_followed', $notifsF1[0]->type);

        $notifsF2 = $this->notificationRepo->findUnreadByUser(3);
        $this->assertCount(1, $notifsF2);
        $this->assertSame('new_post_from_followed', $notifsF2[0]->type);

        $notifsBystander = $this->notificationRepo->findUnreadByUser(4);
        $this->assertCount(0, $notifsBystander);
    }
}
