<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Plugins\DataSaverPlugin\Application\Service\OfflineArchiveService;
use App\Plugins\DataSaverPlugin\Domain\LetterAvatarGenerator;
use App\Plugins\DataSaverPlugin\Http\Controllers\OfflineThreadApiController;
use PHPUnit\Framework\TestCase;

final class OfflineThreadApiTest extends TestCase
{
    private Connection $connection;
    private EntityManager $entityManager;
    private OfflineArchiveService $archiveService;
    private OfflineThreadApiController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
        $this->entityManager = new EntityManager($this->connection);

        $threadRepo = new EntityManagerThreadRepository($this->entityManager);
        $postRepo = new EntityManagerPostRepository($this->entityManager);
        $letterAvatar = new LetterAvatarGenerator();

        $this->archiveService = new OfflineArchiveService($threadRepo, $postRepo, $letterAvatar);
        $this->controller = new OfflineThreadApiController($this->archiveService);
    }

    public function testExportValidThreadReturnsJsonData(): void
    {
        $thread = new Thread();
        $thread->title = 'Offline Okuma Deneme';
        $thread->slug = 'offline-okuma-deneme';
        $thread->created_at = '2026-09-19 12:00:00';
        $this->entityManager->persist($thread);
        $this->entityManager->flush();

        $post = new Post();
        $post->thread_id = (int)$thread->id;
        $post->content = '<p>Merhaba <script>alert(1)</script><img src="https://example.com/banner.png" alt="Solo Leveling" /> dünya!</p>';
        $post->created_at = '2026-09-19 12:05:00';
        $post->author_name = 'Sung Jinwoo';
        $this->entityManager->persist($post);
        $this->entityManager->flush();

        $request = new Psr7Request('GET', '/api/v1/threads/' . $thread->id . '/offline');
        $response = $this->controller->export($request, (string)$thread->id);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertIsArray($body);
        self::assertTrue($body['success']);
        $payload = $body['data'];
        self::assertSame(2, $payload['version']);
        self::assertSame((int)$thread->id, $payload['thread']['id']);
        self::assertSame('Offline Okuma Deneme', $payload['thread']['title']);
        self::assertCount(1, $payload['posts']);

        $firstPost = $payload['posts'][0];
        self::assertSame('Sung Jinwoo', $firstPost['author']['username']);
        self::assertSame('SJ', $firstPost['author']['initials']);
        self::assertStringNotContainsString('<script>', $firstPost['content_text']);
        self::assertCount(1, $firstPost['images']);
        self::assertSame('https://example.com/banner.png', $firstPost['images'][0]['src']);
        self::assertSame('Solo Leveling', $firstPost['images'][0]['alt']);
        self::assertGreaterThan(0, $payload['byte_size']);
    }

    public function testExportNotFoundThreadThrowsException(): void
    {
        $this->expectException(NotFoundException::class);
        $request = new Psr7Request('GET', '/api/v1/threads/9999/offline');
        $this->controller->export($request, '9999');
    }

    public function testExportPrivateThreadThrowsForbiddenException(): void
    {
        $thread = new Thread();
        $thread->title = 'Gizli Konu';
        $thread->slug = 'gizli-konu';
        $thread->is_private = true;
        $thread->created_at = '2026-09-19 12:00:00';
        $this->entityManager->persist($thread);
        $this->entityManager->flush();

        $this->expectException(ForbiddenException::class);
        $request = new Psr7Request('GET', '/api/v1/threads/' . $thread->id . '/offline');
        $this->controller->export($request, (string)$thread->id);
    }

    public function testSanitizeTextAndExtractImages(): void
    {
        $rawHtml = '<div><script>evil()</script>Metin <img src="pic.jpg" alt="resim"> ve <a href="#">link</a></div>';

        $sanitized = $this->archiveService->sanitizeText($rawHtml);
        self::assertStringNotContainsString('evil', $sanitized);
        self::assertStringNotContainsString('<img', $sanitized);
        self::assertStringContainsString('Metin', $sanitized);
        self::assertStringContainsString('<a href="#">link</a>', $sanitized);

        $images = $this->archiveService->extractImages($rawHtml);
        self::assertCount(1, $images);
        self::assertSame('pic.jpg', $images[0]['src']);
        self::assertSame('resim', $images[0]['alt']);
    }
}
