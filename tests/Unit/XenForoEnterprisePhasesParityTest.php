<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Enums\UserStatus;
use App\Modules\Forum\Application\Port\ThreadDenormalizationPortInterface;
use App\Modules\Forum\Application\Service\MultiQuoteService;
use App\Modules\Forum\Application\Service\ReadMarkingService;
use App\Modules\Forum\Application\Service\ThreadDenormalizationService;
use App\Modules\IdentityAccess\Application\Service\NodePermissionAnalyzerService;
use App\Modules\IdentityAccess\Application\Service\UserUpgradeService;
use App\Modules\IdentityAccess\Application\Service\VisualPermissionMatrixService;
use App\Modules\Moderation\Application\Service\ApprovalQueueService;
use App\Modules\Moderation\Application\Service\GraduatedWarningActionService;
use App\Modules\Moderation\Application\Service\SpamCleanerService;
use App\Modules\Operations\Application\Service\AdminBatchUpdateService;
use App\Modules\Operations\Application\Service\AdminDeepSearchService;
use App\Modules\Operations\Application\Service\AdminOptimisticLockService;
use App\Modules\Operations\Application\Service\SystemRebuildAndHealthService;
use App\View\TemplateModificationEngine;
use Framework\Engine\ClassExtensionChainResolver;
use Framework\Engine\Compiler\TemplateModificationCompiler;
use Framework\Engine\ExtensionSafeModeManager;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class XenForoEnterprisePhasesParityTest extends TestCase
{
    protected function tearDown(): void
    {
        TemplateModificationEngine::getInstance()->clear();
        TemplateModificationEngine::getInstance()->setCompiler(null);
        parent::tearDown();
    }

    public function testPhaseOnePortContractReadPruningAndHealthCheck(): void
    {
        $denorm = new ThreadDenormalizationService();
        self::assertInstanceOf(ThreadDenormalizationPortInterface::class, $denorm);

        $rebuild = new SystemRebuildAndHealthService($denorm);
        $health = $rebuild->inspectSystemHealth();
        self::assertTrue($health['healthy']);
        self::assertSame(PHP_VERSION, $health['php_version']);

        $readMarking = new ReadMarkingService(null, 30);
        $now = 1750000000;
        $oldDate = gmdate('Y-m-d H:i:s', $now - (45 * 86400));
        $recentDate = gmdate('Y-m-d H:i:s', $now - (5 * 86400));

        $readMarking->markThreadRead(10, 100, 500, $oldDate);
        $readMarking->markThreadRead(10, 101, 505, $recentDate);
        $readMarking->markCategoryRead(10, 4, $oldDate);

        $prunedCount = $readMarking->pruneExpiredReadPositions($now);
        self::assertSame(2, $prunedCount);
    }

    public function testPhaseTwoCompilerTestPreviewSafeModeCircuitBreakerAndChainMetadata(): void
    {
        $compiler = new TemplateModificationCompiler();
        $compiler->register('vendor/seo', 'inject_meta', 'layouts/base', TemplateModificationCompiler::ACTION_INSERT_AFTER, '<head>', '<meta name="xenforo" content="v2">');

        $hash1 = $compiler->getCompiledHash('layouts/base');
        $hashClean = $compiler->getCompiledHash('layouts/other');
        self::assertNotSame($hash1, $hashClean);

        $dryRun = $compiler->testModification(
            "<head>\n<title>Forum</title>\n</head>",
            TemplateModificationCompiler::ACTION_INSERT_BEFORE,
            '</head>',
            "<link rel=\"canonical\" href=\"/\">\n"
        );
        self::assertSame('applied', $dryRun['status']);
        self::assertSame(1, $dryRun['matched_count']);
        self::assertGreaterThan(0, $dryRun['changed_lines']);

        $engine = TemplateModificationEngine::getInstance();
        $engine->setCompiler($compiler);
        $compiledHtml = $engine->apply('layouts/base.twig', '<head><title>Test</title></head>');
        self::assertStringContainsString('<meta name="xenforo" content="v2">', $compiledHtml);
        self::assertNotEmpty($engine->getExecutionReport('layouts/base'));

        $preview = $engine->previewModification('<div>Hello</div>', TemplateModificationEngine::ACTION_APPEND, 'Hello', ' World');
        self::assertSame('<div>Hello World</div>', $preview['preview']);

        $safeMode = new ExtensionSafeModeManager(false, 2);
        $safeMode->recordExtensionFault('vendor/flaky', new RuntimeException('First transient error'));
        self::assertFalse($safeMode->isExtensionFaulted('vendor/flaky'));

        $safeMode->recordExtensionFault('vendor/flaky', new RuntimeException('Second fatal error'));
        self::assertTrue($safeMode->isExtensionFaulted('vendor/flaky'));
        self::assertSame(1, $safeMode->getHealthReport()['faulted_count']);

        $safeMode->clearExtensionFault('vendor/flaky');
        self::assertFalse($safeMode->isExtensionFaulted('vendor/flaky'));

        $chain = new ClassExtensionChainResolver();
        $chain->extend('App\\Service\\Mailer', static fn (object $inner): object => $inner, 20, 'ext/b');
        $chain->extend('App\\Service\\Mailer', static fn (object $inner): object => $inner, 5, 'ext/a');
        $meta = $chain->getChainMetadata('App\\Service\\Mailer');
        self::assertCount(2, $meta);
        self::assertSame('ext/a', $meta[0]['extension_id']);
        self::assertSame(1, $meta[0]['execution_order']);
    }

    public function testPhaseThreeGroupedSearchBatchPreviewOptimisticLockAndPermissionSimulation(): void
    {
        $search = new AdminDeepSearchService(false);
        $search->indexDefaultSettings([
            'board_title' => ['label' => 'Board Title', 'description' => 'Main title', 'group' => 'general'],
        ]);
        $search->registerPermissions([
            'forum.StickThread' => ['label' => 'Stick / Pin Threads', 'group' => 'forum'],
        ]);
        $search->registerTemplates(['components/thread_row.twig']);
        $search->registerPhrases(['threads.pin_thread' => 'Pin Thread']);
        $search->registerQuickActions([
            ['key' => 'flush_cache', 'title' => 'Flush Thread Cache', 'url' => '/admin/cache/clear'],
        ]);

        $grouped = $search->searchGrouped('thread', 5);
        self::assertArrayHasKey('permission', $grouped);
        self::assertArrayHasKey('template', $grouped);
        self::assertArrayHasKey('phrase', $grouped);
        self::assertArrayHasKey('quick_action', $grouped);

        $batch = new AdminBatchUpdateService();
        $threads = [
            new Thread(['id' => 1, 'category_id' => 2, 'user_id' => 9, 'title' => 'Solved Guide', 'is_solved' => true, 'views' => 250]),
            new Thread(['id' => 2, 'category_id' => 2, 'user_id' => 9, 'title' => 'Unsolved Question', 'is_solved' => false, 'views' => 10]),
        ];
        $preview = $batch->previewThreadBatch($threads, ['is_solved' => true, 'min_views' => 100]);
        self::assertSame(1, $preview['matched_count']);
        self::assertSame([1], $preview['matched_ids']);

        $lockService = new AdminOptimisticLockService();
        $row = ['id' => 42, 'title' => 'Node Config', 'updated_at' => '2026-10-15 00:00:00'];
        $token = $lockService->computeVersionToken($row);
        self::assertTrue($lockService->verifyVersionToken($row, $token));

        $job = $lockService->startJob('rebuild_threads', 200);
        self::assertSame('running', $job['status']);
        $jobStep = $lockService->advanceJob('rebuild_threads', 100, 100, true);
        self::assertSame(50.0, $jobStep['progress_percent']);
        $jobDone = $lockService->advanceJob('rebuild_threads', 100, 200, false);
        self::assertSame('completed', $jobDone['status']);
        self::assertSame(100.0, $jobDone['progress_percent']);

        $analyzer = new NodePermissionAnalyzerService();
        $analyzer->setRolePermission('1', 'forum.view', NodePermissionAnalyzerService::STATE_ALLOW);
        $analyzer->setNodePermission(5, '1', 'forum.delete_any', NodePermissionAnalyzerService::STATE_NEVER);
        $matrix = new VisualPermissionMatrixService($analyzer);
        $user = new User(['id' => 7, 'username' => 'tester', 'role_id' => 1]);
        $sim = $matrix->simulateUserPermissions($user, ['forum.view', 'forum.delete_any'], 5);
        self::assertTrue($sim['permissions']['forum.view']['allowed']);
        self::assertFalse($sim['permissions']['forum.delete_any']['allowed']);
    }

    public function testPhaseFourApprovalQueueMultiQuoteWarningRollbackAndUpgradeIdempotency(): void
    {
        $queue = new ApprovalQueueService();
        $queue->enqueue(ApprovalQueueService::CONTENT_THREAD, 101, 15, 'akismet_flagged');
        $queue->enqueue(ApprovalQueueService::CONTENT_POST, 202, 16, 'new_user_link');
        self::assertCount(2, $queue->getPendingItems());

        $bulk = $queue->bulkProcess([
            'thread:101' => 'approve',
            'post:202' => 'reject',
        ], 1);
        self::assertSame(1, $bulk['approved_count']);
        self::assertSame(1, $bulk['rejected_count']);
        self::assertCount(0, $queue->getPendingItems());

        $multiQuote = new MultiQuoteService();
        $p1 = new Post(['id' => 11, 'thread_id' => 3, 'user_id' => 4, 'author_name' => 'alice', 'content' => 'Full post text']);
        $p2 = new Post(['id' => 12, 'thread_id' => 5, 'user_id' => 8, 'author_name' => 'bob', 'content' => 'Another post']);
        $multiQuote->addPostToQuoteQueue(99, $p1, 'Selected snippet');
        $multiQuote->addPostToQuoteQueue(99, $p2);
        $formatted = $multiQuote->formatMultiQuotePayload(99);
        self::assertStringContainsString('[alice](#post-11)', $formatted);
        self::assertStringContainsString('Selected snippet', $formatted);
        self::assertStringContainsString('[bob](#post-12)', $formatted);
        self::assertEmpty($multiQuote->getQueuedQuotes(99));

        $spamCleaner = new SpamCleanerService();
        $spammer = new User(['id' => 66, 'username' => 'spammer', 'status' => UserStatus::ACTIVE->value]);
        $spamCleaner->cleanSpammer($spammer, 1, [], [], '203.0.113.99');
        self::assertTrue($spamCleaner->isIpBanned('203.0.113.99'));
        $spamCleaner->undoSpamClean($spammer, 1);
        self::assertFalse($spamCleaner->isIpBanned('203.0.113.99'));

        $warnings = new GraduatedWarningActionService();
        $warnings->registerThreshold(10, GraduatedWarningActionService::ACTION_TEMP_SUSPEND, null, 7);
        $warnedUser = new User(['id' => 77, 'status' => UserStatus::ACTIVE->value]);
        $warnings->evaluateThresholds($warnedUser, 12);
        self::assertSame(UserStatus::SUSPENDED->value, $warnedUser->status);
        $warnings->evaluateThresholds($warnedUser, 4);
        self::assertSame(UserStatus::ACTIVE->value, $warnedUser->status);

        $upgrades = new UserUpgradeService();
        $upgrades->registerPlan('pro_tier', 'Pro Tier', 1000, 'USD', 30, 88);
        $buyer = new User(['id' => 50, 'role_id' => 1]);
        $sub1 = $upgrades->purchaseUpgrade($buyer, 'pro_tier', 'pay_idem_1');
        $sub2 = $upgrades->purchaseUpgrade($buyer, 'pro_tier', 'pay_idem_1');
        self::assertSame($sub1['starts_at'], $sub2['starts_at']);
        self::assertTrue($upgrades->cancelSubscription($buyer, 'pay_idem_1'));
        self::assertFalse(in_array(88, $buyer->getSecondaryRoleIds(), true));
    }
}
