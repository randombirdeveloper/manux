<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\ExtensionArchiveManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Role;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\Forum\Application\Service\ThreadTypeAndFieldService;
use App\Modules\IdentityAccess\Application\Service\NodePermissionAnalyzerService;
use App\Modules\IdentityAccess\Application\Service\UserGroupPromotionService;
use App\Modules\Moderation\Application\Service\InlineModerationService;
use App\View\TemplateEngine;
use App\View\TemplateModificationEngine;
use App\View\Theme\ThemeHookEngine;
use App\View\ThemeManager;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class XenForoArchitectureCapabilitiesTest extends TestCase
{
    protected function tearDown(): void
    {
        TemplateModificationEngine::getInstance()->clear();
        ThemeHookEngine::getInstance()->clear();
        parent::tearDown();
    }

    public function testThreadTypesBestAnswerSuggestionVotingAndCustomFields(): void
    {
        $service = new ThreadTypeAndFieldService();
        $service->registerCategoryField(5, 'os_version', [
            'label' => 'İşletim Sistemi',
            'type' => 'select',
            'required' => true,
            'options' => ['Linux', 'Windows', 'macOS'],
        ]);
        $service->registerCategoryField(5, 'episode_number', [
            'label' => 'Bölüm',
            'type' => 'number',
            'required' => false,
        ]);

        $encoded = $service->validateAndEncodeCustomFields(5, [
            'os_version' => 'Linux',
            'episode_number' => '12',
        ]);

        $thread = new Thread([
            'id' => 10,
            'category_id' => 5,
            'title' => 'Kernel Panic Çözümü',
            'thread_type' => 'question',
            'custom_fields' => $encoded,
        ]);
        $post = new Post([
            'id' => 99,
            'thread_id' => 10,
            'user_id' => 2,
            'content' => 'initramfs güncelleyin.',
        ]);

        $service->markBestAnswer($thread, $post);
        self::assertTrue($thread->is_solved);
        self::assertSame(99, $thread->solution_post_id);
        self::assertTrue($post->is_solution);

        $badgeHtml = $service->renderThreadTypeBadgeHtml($thread);
        self::assertStringContainsString('data-thread-type=\'question\'', $badgeHtml);
        self::assertStringContainsString('Çözüldü', $badgeHtml);

        $fieldsHtml = $service->renderCustomFieldsHtml($thread);
        self::assertStringContainsString('İşletim Sistemi:', $fieldsHtml);
        self::assertStringContainsString('Linux', $fieldsHtml);
        self::assertStringContainsString('12', $fieldsHtml);

        $suggestionThread = new Thread(['id' => 11, 'thread_type' => 'suggestion']);
        $service->voteSuggestion($suggestionThread, 1);
        $service->voteSuggestion($suggestionThread, 1);
        $service->setSuggestionStatus($suggestionThread, 'planned');

        self::assertSame(2, $suggestionThread->suggestion_votes);
        self::assertSame('planned', $suggestionThread->suggestion_status);
        self::assertStringContainsString('Öneri (2 Oy)', $service->renderThreadTypeBadgeHtml($suggestionThread));
    }

    public function testInlineModerationMergeThreadsAndSplitMovePosts(): void
    {
        $threadStore = [
            1 => new Thread(['id' => 1, 'category_id' => 3, 'user_id' => 10, 'title' => 'Ana Konu', 'content' => 'İlk mesaj', 'reply_count' => 1]),
            2 => new Thread(['id' => 2, 'category_id' => 3, 'user_id' => 11, 'title' => 'Birleşecek Konu', 'content' => 'Birleşen OP', 'reply_count' => 1]),
        ];
        $postStore = [
            101 => new Post(['id' => 101, 'thread_id' => 1, 'user_id' => 12, 'content' => 'Ana konu yanıtı']),
            102 => new Post(['id' => 102, 'thread_id' => 2, 'user_id' => 13, 'content' => 'İkinci konu yanıtı 1']),
            103 => new Post(['id' => 103, 'thread_id' => 2, 'user_id' => 14, 'content' => 'İkinci konu yanıtı 2']),
        ];

        $threadRepo = $this->createInMemoryThreadRepository($threadStore);
        $postRepo = $this->createInMemoryPostRepository($postStore);

        $modService = new InlineModerationService($threadRepo, $postRepo);
        $mergeResult = $modService->mergeThreads(1, [2], 1, true);

        self::assertSame([2], $mergeResult['merged_source_ids']);
        self::assertSame(3, $mergeResult['moved_post_count']);
        self::assertNotNull($threadStore[2]->deleted_at);
        self::assertArrayHasKey(2, $modService->getRedirects());
        self::assertSame(1, $modService->getRedirects()[2]->target_thread_id);

        $newSplitThread = $modService->moveOrSplitPosts(1, [102, 103], 0, 'Bölünmüş Yeni Konu', 4);
        self::assertInstanceOf(Thread::class, $newSplitThread);
        self::assertSame('Bölünmüş Yeni Konu', $newSplitThread->title);
        self::assertSame(4, $newSplitThread->category_id);
        self::assertSame(1, $newSplitThread->reply_count);
    }

    public function testTemplateModificationEngineAndTwigHooks(): void
    {
        $themesPath = sys_get_temp_dir() . '/manux_xf_tm_' . uniqid('', true);
        mkdir($themesPath, 0755, true);
        $scaffolder = new \App\View\Theme\ThemeScaffolder($themesPath);
        $scaffolder->scaffold('default', 'Default');
        $childDir = $scaffolder->scaffold('zenith', 'Zenith');
        file_put_contents(
            $childDir . '/templates/components/hero.twig',
            '<section class="hero hero--zenith"><h1>{{ props.title }}</h1><p>{{ props.subtitle }}</p></section>'
        );

        try {
            $engine = new TemplateEngine(new ThemeManager('zenith', $themesPath));

            TemplateModificationEngine::getInstance()->addModification(
                'components/hero',
                'inject_zenith_promo_banner',
                TemplateModificationEngine::ACTION_APPEND,
                'hero--zenith"',
                ' data-modified-by="xenforo-tm"'
            );

            $rendered = $engine->render('components/hero', [
                'props' => [
                    'title' => 'Modifiye Başlık',
                    'subtitle' => 'Modifiye Alt Başlık',
                ],
            ]);

            self::assertStringContainsString('data-modified-by="xenforo-tm"', $rendered);
            self::assertStringContainsString('Modifiye Başlık', $rendered);
        } finally {
            (new ExtensionArchiveManager())->cleanupDirectory($themesPath);
        }
    }

    public function testExtensionArchiveManagerExportInstallAndZipSlipProtection(): void
    {
        $archiveManager = new ExtensionArchiveManager();
        $tmpDir = sys_get_temp_dir() . '/manux_ext_test_' . uniqid('', true);
        mkdir($tmpDir . '/src_themes', 0755, true);
        $themesPath = (new \App\View\Theme\ThemeScaffolder($tmpDir . '/src_themes'))->scaffold('zenith', 'Zenith');
        file_put_contents($themesPath . '/templates/components/hero.twig', '<section class="hero--zenith"></section>');
        $zipPath = $tmpDir . '/zenith.zip';
        $installBase = $tmpDir . '/installed_themes';

        try {
            $archiveManager->exportDirectoryToZip($themesPath, $zipPath);
            self::assertFileExists($zipPath);

            $installed = $archiveManager->installFromZip($zipPath, $installBase, false);
            self::assertSame('zenith', $installed['slug']);
            self::assertFileExists($installed['path'] . '/extension.json');
            self::assertFileExists($installed['path'] . '/templates/components/hero.twig');

            $maliciousZipPath = $tmpDir . '/malicious.zip';
            $badZip = new ZipArchive();
            $badZip->open($maliciousZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $badZip->addFromString('extension.json', '{"slug":"evil","name":"Evil"}');
            $badZip->addFromString('../../evil.txt', 'pwned');
            $badZip->close();

            $this->expectException(InvalidArgumentException::class);
            $archiveManager->installFromZip($maliciousZipPath, $installBase, false);
        } finally {
            $archiveManager->cleanupDirectory($tmpDir);
        }
    }

    public function testNodePermissionAnalyzerTriStateAndUserGroupPromotions(): void
    {
        $analyzer = new NodePermissionAnalyzerService();
        $analyzer->setRoleInheritance('moderator', ['member']);
        $analyzer->setRolePermission('member', 'forum.post_thread', NodePermissionAnalyzerService::STATE_ALLOW);
        $analyzer->setNodePermission(9, 'member', 'forum.post_thread', NodePermissionAnalyzerService::STATE_NEVER);
        $analyzer->setNodePermission(9, 'moderator', 'forum.post_thread', NodePermissionAnalyzerService::STATE_ALLOW);

        self::assertTrue($analyzer->check(['moderator'], 'forum.post_thread', 1));
        $report = $analyzer->analyze(['moderator'], 'forum.post_thread', 9);
        self::assertFalse($report['allowed']);
        self::assertSame(NodePermissionAnalyzerService::STATE_NEVER, $report['final_state']);
        self::assertNotEmpty($report['steps']);

        $promotionService = new UserGroupPromotionService();
        $promotionService->registerRule('veteran_member', [
            'min_posts' => 50,
            'min_reputation' => 20,
            'max_warning_points' => 0,
            'min_days_registered' => 30,
            'require_email_verified' => true,
        ], 7, 'Veteran Member');

        $user = new User([
            'id' => 55,
            'username' => 'veteran_candidate',
            'role_id' => Role::ROLE_MEMBER,
            'post_count' => 75,
            'reputation' => 35,
            'email_verified_at' => '2026-01-01 00:00:00',
            'created_at' => date('Y-m-d H:i:s', time() - 45 * 86400),
        ]);

        $promoted = $promotionService->evaluateAndPromote($user, 0);
        self::assertCount(1, $promoted);
        self::assertSame(7, $user->role_id);
        self::assertSame('Veteran Member', $user->role);
    }

    private function createInMemoryThreadRepository(array &$store): ThreadRepositoryInterface
    {
        return new class ($store) implements ThreadRepositoryInterface {
            private array $store;
            public function __construct(array &$store)
            {
                $this->store = &$store;
            }
            public function find(int $id): ?object
            {
                return $this->store[$id] ?? null;
            }
            public function findAll(): array
            {
                return array_values($this->store);
            }
            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->store);
            }
            public function findOneBy(array $criteria): ?object
            {
                return null;
            }
            public function save(object $entity): void
            {
                if ($entity instanceof Thread) {
                    $entity->id ??= count($this->store) + 100;
                    $this->store[$entity->id] = $entity;
                }
            }
            public function delete(object $entity): void
            {
                if ($entity instanceof Thread && $entity->id !== null) {
                    unset($this->store[$entity->id]);
                }
            }
            public function findBySlug(string $slug): ?Thread
            {
                return null;
            }
            public function findByCategory(int $categoryId, int $limit = 20, int $offset = 0): array
            {
                return [];
            }
            public function findLatest(int $limit = 10): array
            {
                return [];
            }
            public function findByUser(int $userId, int $limit = 20): array
            {
                return [];
            }
            public function incrementViews(int $threadId): void
            {
            }
            public function count(array $criteria = []): int
            {
                return count($this->store);
            }
        };
    }

    private function createInMemoryPostRepository(array &$store): PostRepositoryInterface
    {
        return new class ($store) implements PostRepositoryInterface {
            private array $store;
            public function __construct(array &$store)
            {
                $this->store = &$store;
            }
            public function find(int $id): ?object
            {
                return $this->store[$id] ?? null;
            }
            public function findAll(): array
            {
                return array_values($this->store);
            }
            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->store);
            }
            public function findOneBy(array $criteria): ?object
            {
                return null;
            }
            public function save(object $entity): void
            {
                if ($entity instanceof Post) {
                    $entity->id ??= count($this->store) + 500;
                    $this->store[$entity->id] = $entity;
                }
            }
            public function delete(object $entity): void
            {
            }
            public function findByThread(int $threadId, int $limit = 50, int $offset = 0): array
            {
                return array_values(array_filter(
                    $this->store,
                    static fn (Post $p): bool => $p->thread_id === $threadId && $p->deleted_at === null
                ));
            }
            public function findByUser(int $userId, int $limit = 20): array
            {
                return [];
            }
            public function count(array $criteria = []): int
            {
                return count($this->store);
            }
            public function getReplyCountsForThreads(array $threadIds): array
            {
                return [];
            }
            public function getLastPostsForThreads(array $threadIds): array
            {
                return [];
            }
        };
    }
}
