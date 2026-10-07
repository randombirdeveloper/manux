<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Console;

use App\Console\CommandRegistry;
use App\Core\Container;
use App\Database\Connection;
use App\I18n\Translator;
use App\Modules\Engagement\Application\Service\EngagementMigrationConsumer;
use App\Modules\Experience\Application\Service\ExperienceMigrationConsumer;
use App\Modules\Forum\Application\Service\ForumMigrationConsumer;
use App\Modules\IdentityAccess\Application\Service\IdentityMigrationConsumer;
use App\Modules\Messaging\Application\Service\MessagingMigrationConsumer;
use App\Modules\Migration\Application\Service\ContentAstConverter;
use App\Modules\Migration\Application\Service\LowDowntimeDeltaPipeline;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use App\Modules\Migration\Application\Service\OneOffMigrationPipeline;
use App\Modules\Migration\Application\Service\PluginMatcherService;
use App\Modules\Migration\Application\Service\PluginQuarantineService;
use App\Modules\Migration\Application\Service\RollbackService;
use App\Modules\Migration\Application\Service\ValidationGateService;
use App\Modules\Migration\Infrastructure\Persistence\DatabaseMigrationArtifactRepository;
use App\Modules\Migration\Infrastructure\Persistence\DatabaseMigrationFeatureMatchRepository;
use App\Modules\Migration\Infrastructure\Persistence\DatabaseMigrationIdMapRepository;
use App\Modules\Migration\Infrastructure\Persistence\DatabaseMigrationIssueRepository;
use App\Modules\Migration\Infrastructure\Persistence\DatabaseMigrationRunRepository;
use App\Modules\Migration\Infrastructure\Persistence\DatabaseMigrationStepRepository;
use App\Modules\Migration\Infrastructure\Persistence\DirectDatabaseWriter;
use App\Modules\Migration\Infrastructure\Source\ScratchDatabaseManager;
use App\Modules\Moderation\Application\Service\ModerationMigrationConsumer;
use Manux\Extension\MigrationMyBb\Adapter\MyBbSourceAdapter;
use Manux\Extension\MigrationVBulletin34\Adapter\VBulletin34SourceAdapter;
use Manux\Extension\MigrationVBulletin56\Adapter\VBulletin56SourceAdapter;
use Manux\Extension\MigrationXenForo\Adapter\XenForoSourceAdapter;

final class MigrationConsoleRegistrar
{
    private static ?MigrationOrchestrator $orchestrator = null;

    public static function register(CommandRegistry $registry, Container $container, Translator $translator): void
    {
        $registry->register('migration:analyze', fn () => new MigrationAnalyzeCommand(self::resolveOrchestrator($container), $translator));
        $registry->register('migration:run', fn () => new MigrationRunCommand(self::resolveOrchestrator($container), $translator));
        $registry->register('migration:resume', fn () => new MigrationResumeCommand(self::resolveOrchestrator($container), $translator));
        $registry->register('migration:validate', fn () => new MigrationValidateCommand(self::resolveOrchestrator($container), $translator));
        $registry->register('migration:cutover', fn () => new MigrationCutoverCommand(self::resolveOrchestrator($container), $translator));
        $registry->register('migration:rollback', fn () => new MigrationRollbackCommand(self::resolveOrchestrator($container), $translator));
        $registry->register('migration:report', fn () => new MigrationReportCommand(self::resolveOrchestrator($container), $translator));
    }

    private static function resolveOrchestrator(Container $container): MigrationOrchestrator
    {
        if (self::$orchestrator !== null) {
            return self::$orchestrator;
        }

        if ($container->has(MigrationOrchestrator::class)) {
            $resolved = $container->get(MigrationOrchestrator::class);
            if ($resolved instanceof MigrationOrchestrator) {
                self::$orchestrator = $resolved;
                return self::$orchestrator;
            }
        }

        $conn = $container->has(Connection::class) ? $container->get(Connection::class) : new Connection();
        $runRepo = new DatabaseMigrationRunRepository($conn);
        $stepRepo = new DatabaseMigrationStepRepository($conn);
        $idMapRepo = new DatabaseMigrationIdMapRepository($conn);
        $issueRepo = new DatabaseMigrationIssueRepository($conn);
        $featureMatchRepo = new DatabaseMigrationFeatureMatchRepository($conn);
        $artifactRepo = new DatabaseMigrationArtifactRepository($conn);

        $writer = new DirectDatabaseWriter($conn);
        $astConverter = new ContentAstConverter($idMapRepo);

        $consumers = [
            new IdentityMigrationConsumer($writer, $idMapRepo),
            new ForumMigrationConsumer($writer, $idMapRepo, $astConverter),
            new MessagingMigrationConsumer($writer, $idMapRepo),
            new EngagementMigrationConsumer($writer, $idMapRepo),
            new ModerationMigrationConsumer($writer, $idMapRepo),
            new ExperienceMigrationConsumer($writer),
        ];

        $adapters = [
            new MyBbSourceAdapter(),
            new XenForoSourceAdapter(),
            new VBulletin34SourceAdapter(),
            new VBulletin56SourceAdapter(),
        ];

        $pipeline = new OneOffMigrationPipeline($runRepo, $stepRepo, $idMapRepo, $issueRepo, $consumers);
        $deltaPipeline = new LowDowntimeDeltaPipeline($runRepo, $stepRepo, $idMapRepo, $issueRepo, $pipeline);
        $validationGate = new ValidationGateService($runRepo, $idMapRepo, $issueRepo, $artifactRepo, $writer);
        $rollbackService = new RollbackService($runRepo, $idMapRepo, $stepRepo, $artifactRepo, $writer, $consumers);
        $pluginMatcher = new PluginMatcherService();
        $quarantineService = new PluginQuarantineService();
        $scratchDb = new ScratchDatabaseManager();

        self::$orchestrator = new MigrationOrchestrator(
            $runRepo,
            $stepRepo,
            $idMapRepo,
            $issueRepo,
            $pipeline,
            $deltaPipeline,
            $validationGate,
            $rollbackService,
            $pluginMatcher,
            $quarantineService,
            $scratchDb,
            $adapters
        );

        return self::$orchestrator;
    }
}
