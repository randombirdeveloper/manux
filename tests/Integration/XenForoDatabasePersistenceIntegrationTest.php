<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\EntityStoreInterface;
use App\Console\Commands\ForumRebuildCommand;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Enums\UserStatus;
use App\Modules\Forum\Application\Port\ThreadDenormalizationPortInterface;
use App\Modules\Forum\Application\Service\MultiQuoteService;
use App\Modules\Forum\Application\Service\ThreadTypeAndFieldService;
use App\Modules\Forum\Application\Service\UrlUnfurlService;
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
use App\Providers\DatabaseServiceProvider;
use PHPUnit\Framework\TestCase;

final class XenForoDatabasePersistenceIntegrationTest extends TestCase
{
    private Connection $conn;
    private EntityManager $em;
    private Container $container;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($this->conn);
        $this->container = new Container();
        Container::setInstance($this->container);
        $this->container->instance(Connection::class, $this->conn);
        $this->container->instance(EntityManager::class, $this->em);
        $this->container->instance(EntityStoreInterface::class, $this->em);

        (new DatabaseServiceProvider($this->container))->register();

        $mig182 = \App\Core\FileLoader::load(dirname(__DIR__, 2) . '/database/migrations/182_xenforo_denormalization_and_read_marking.php');
        $mig182->up($this->conn->getPdo());

        $mig183 = \App\Core\FileLoader::load(dirname(__DIR__, 2) . '/database/migrations/183_xenforo_secondary_roles_compiled_permissions_and_custom_fields.php');
        $mig183->up($this->conn->getPdo());

        $mig184 = \App\Core\FileLoader::load(dirname(__DIR__, 2) . '/database/migrations/184_xenforo_spam_cleaner_warning_actions_unfurl_and_upgrades.php');
        $mig184->up($this->conn->getPdo());
    }

    public function testAllXenForoServicesAreRegisteredAsSingletonsInContainer(): void
    {
        $services = [
            ThreadDenormalizationPortInterface::class,
            ThreadTypeAndFieldService::class,
            UrlUnfurlService::class,
            MultiQuoteService::class,
            NodePermissionAnalyzerService::class,
            VisualPermissionMatrixService::class,
            UserUpgradeService::class,
            SpamCleanerService::class,
            GraduatedWarningActionService::class,
            ApprovalQueueService::class,
            AdminDeepSearchService::class,
            AdminBatchUpdateService::class,
            AdminOptimisticLockService::class,
            SystemRebuildAndHealthService::class,
        ];

        foreach ($services as $serviceClass) {
            self::assertTrue($this->container->has($serviceClass), "Container missing binding for {$serviceClass}");
            $first = $this->container->get($serviceClass);
            $second = $this->container->get($serviceClass);
            self::assertSame($first, $second, "Service {$serviceClass} must be registered as singleton");
        }
    }

    public function testDatabasePersistenceForCustomFieldsNodePermissionsUnfurlAndModeration(): void
    {
        $fieldWriter = new ThreadTypeAndFieldService(null, null, $this->em);
        $fieldWriter->registerCategoryField(7, 'gpu_model', [
            'label' => 'GPU Model',
            'type' => 'select',
            'required' => true,
            'options' => ['RTX 4090', 'RX 7900 XTX'],
        ]);

        $fieldReader = new ThreadTypeAndFieldService(null, null, $this->em);
        $loadedSchema = $fieldReader->getCategoryFields(7);
        self::assertArrayHasKey('gpu_model', $loadedSchema);
        self::assertSame(['RTX 4090', 'RX 7900 XTX'], $loadedSchema['gpu_model']['options']);

        $permWriter = new NodePermissionAnalyzerService($this->em);
        $permWriter->persistNodeRule(3, 'member', 'forum.post_reply', NodePermissionAnalyzerService::STATE_ALLOW, 10);
        $permWriter->persistNodeRule(0, 'member', 'forum.view', NodePermissionAnalyzerService::STATE_ALLOW, null);

        $permReader = new NodePermissionAnalyzerService($this->em);
        $loadedCount = $permReader->loadPersistedRules();
        self::assertSame(2, $loadedCount);
        self::assertTrue($permReader->check('member', 'forum.post_reply', 3));
        self::assertSame(10, $permReader->resolveQuota('member', 'forum.post_reply', 3));

        $unfurlWriter = new UrlUnfurlService($this->em, 3600);
        $unfurlWriter->extractMetadataFromHtml(
            'https://example.org/xenforo-parity',
            '<html><head><meta property="og:title" content="XenForo DB Cache"><meta property="og:description" content="Cached desc"></head></html>'
        );

        $unfurlReader = new UrlUnfurlService($this->em, 3600);
        $cachedMeta = $unfurlReader->getCachedMetadata('https://example.org/xenforo-parity');
        self::assertIsArray($cachedMeta);
        self::assertSame('XenForo DB Cache', $cachedMeta['title']);

        $spamWriter = new SpamCleanerService(null, null, null, null, $this->em);
        $spamUser = new User(['id' => 91, 'username' => 'bot91', 'status' => UserStatus::ACTIVE->value]);
        $t = new Thread(['id' => 501, 'user_id' => 91, 'title' => 'Spam']);
        $p = new Post(['id' => 601, 'thread_id' => 501, 'user_id' => 91, 'content' => 'Spam post']);
        $spamWriter->cleanSpammer($spamUser, 1, [$t], [$p]);

        $spamReader = new SpamCleanerService(null, null, null, null, $this->em);
        $undoResult = $spamReader->undoSpamClean($spamUser, 1, [$t], [$p]);
        self::assertTrue($undoResult['restored']);
        self::assertSame([501], $undoResult['restored_thread_ids']);
        self::assertSame([601], $undoResult['restored_post_ids']);

        $warnWriter = new GraduatedWarningActionService(null, null, $this->em);
        $warnWriter->registerThreshold(15, GraduatedWarningActionService::ACTION_PERMANENT_BAN);

        $warnReader = new GraduatedWarningActionService(null, null, $this->em);
        $offender = new User(['id' => 92, 'status' => UserStatus::ACTIVE->value]);
        $triggered = $warnReader->evaluateThresholds($offender, 20);
        self::assertCount(1, $triggered);
        self::assertSame(UserStatus::BANNED->value, $offender->status);

        $cmd = new ForumRebuildCommand(new SystemRebuildAndHealthService(null, $this->em));
        ob_start();
        $exitCode = $cmd->execute(['--batch=50']);
        ob_end_clean();
        self::assertSame(0, $exitCode);
    }
}
