<?php

declare(strict_types=1);

namespace App\Modules\Migration;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Modules\Engagement\Application\Service\EngagementMigrationConsumer;
use App\Modules\Experience\Application\Service\ExperienceMigrationConsumer;
use App\Modules\Forum\Application\Service\ForumMigrationConsumer;
use App\Modules\IdentityAccess\Application\Service\IdentityMigrationConsumer;
use App\Modules\Messaging\Application\Service\MessagingMigrationConsumer;
use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;
use App\Modules\Migration\Application\Service\ContentAstConverter;
use App\Modules\Migration\Application\Service\LegacyRedirectResolver;
use App\Modules\Migration\Application\Service\LowDowntimeDeltaPipeline;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use App\Modules\Migration\Application\Service\OneOffMigrationPipeline;
use App\Modules\Migration\Application\Service\PluginMatcherService;
use App\Modules\Migration\Application\Service\PluginQuarantineService;
use App\Modules\Migration\Application\Service\RollbackService;
use App\Modules\Migration\Application\Service\ValidationGateService;
use App\Modules\Migration\Domain\Contract\MigrationArtifactRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationStepRepositoryInterface;
use App\Modules\Migration\Infrastructure\Persistence\DirectDatabaseWriter;
use App\Modules\Migration\Infrastructure\Persistence\MigrationRepositoryRegistrar;
use App\Modules\Migration\Infrastructure\Source\ScratchDatabaseManager;
use App\Modules\Moderation\Application\Service\ModerationMigrationConsumer;
use App\Domain\Enums\AdminNavGroup;
use App\Navigation\AdminNavItem;
use App\Navigation\AdminNavigationRegistry;
use App\Domain\Enums\SystemCapability;
use Framework\Contracts\Extension\MenuContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use Manux\Extension\MigrationMyBb\Adapter\MyBbSourceAdapter;
use Manux\Extension\MigrationVBulletin34\Adapter\VBulletin34SourceAdapter;
use Manux\Extension\MigrationVBulletin56\Adapter\VBulletin56SourceAdapter;
use Manux\Extension\MigrationXenForo\Adapter\XenForoSourceAdapter;

final class MigrationServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'migration',
                routeName: 'admin.migration',
                labelKey: 'migration.title',
                iconClass: 'fa-cloud-arrow-up',
                group: AdminNavGroup::SYSTEM,
                order: 35,
                permission: SystemCapability::MIGRATION_MANAGE->value,
                extensionNamespace: 'migration',
                parentKey: 'system_tools_group',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('migration', FeatureType::MODULE, self::class, 90);
    }

    public function register(RegistrationContext $context): void
    {
        MigrationRepositoryRegistrar::register($context);

        $context->singleton(DirectDatabaseWriterInterface::class, fn () => new DirectDatabaseWriter());
        $context->singleton(ContentAstConverter::class, fn () => new ContentAstConverter(
            $context->get(MigrationIdMapRepositoryInterface::class)
        ));
        $context->singleton(PluginMatcherService::class, fn () => new PluginMatcherService());
        $context->singleton(PluginQuarantineService::class, fn () => new PluginQuarantineService(
            $context->has(MigrationArtifactRepositoryInterface::class) ? $context->get(MigrationArtifactRepositoryInterface::class) : null
        ));
        $context->singleton(LegacyRedirectResolver::class, fn () => new LegacyRedirectResolver(
            $context->get(MigrationIdMapRepositoryInterface::class)
        ));
        $context->singleton(ValidationGateService::class, fn () => new ValidationGateService(
            $context->get(MigrationRunRepositoryInterface::class),
            $context->get(MigrationIdMapRepositoryInterface::class),
            $context->get(MigrationIssueRepositoryInterface::class),
            $context->has(MigrationArtifactRepositoryInterface::class) ? $context->get(MigrationArtifactRepositoryInterface::class) : null
        ));
        $context->singleton(RollbackService::class, fn () => new RollbackService(
            $context->get(MigrationRunRepositoryInterface::class),
            $context->get(MigrationIdMapRepositoryInterface::class),
            $context->get(MigrationStepRepositoryInterface::class),
            $context->has(MigrationArtifactRepositoryInterface::class) ? $context->get(MigrationArtifactRepositoryInterface::class) : null,
            null,
            $this->resolveConsumers($context)
        ));

        $context->singleton(OneOffMigrationPipeline::class, fn () => new OneOffMigrationPipeline(
            $context->get(MigrationRunRepositoryInterface::class),
            $context->get(MigrationStepRepositoryInterface::class),
            $context->get(MigrationIdMapRepositoryInterface::class),
            $context->get(MigrationIssueRepositoryInterface::class),
            $this->resolveConsumers($context)
        ));

        $context->singleton(LowDowntimeDeltaPipeline::class, fn () => new LowDowntimeDeltaPipeline(
            $context->get(MigrationRunRepositoryInterface::class),
            $context->get(MigrationStepRepositoryInterface::class),
            $context->get(MigrationIdMapRepositoryInterface::class),
            $context->get(MigrationIssueRepositoryInterface::class),
            $context->get(OneOffMigrationPipeline::class)
        ));

        $context->singleton(ScratchDatabaseManager::class, fn () => new ScratchDatabaseManager());

        $context->singleton(MigrationOrchestrator::class, fn () => new MigrationOrchestrator(
            $context->get(MigrationRunRepositoryInterface::class),
            $context->get(MigrationStepRepositoryInterface::class),
            $context->get(MigrationIdMapRepositoryInterface::class),
            $context->get(MigrationIssueRepositoryInterface::class),
            $context->get(OneOffMigrationPipeline::class),
            $context->get(LowDowntimeDeltaPipeline::class),
            $context->get(ValidationGateService::class),
            $context->get(RollbackService::class),
            $context->get(PluginMatcherService::class),
            $context->get(PluginQuarantineService::class),
            $context->get(ScratchDatabaseManager::class),
            $this->resolveAdapters()
        ));
    }

    public function boot(RuntimeContext $context): void
    {
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): iterable
    {
        $definitions = [];
        $webFile = \App\Core\FileLoader::path('routes.migration.web');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, null));

        $apiFile = \App\Core\FileLoader::path('routes.migration.api');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, null));

        return $definitions;
    }

    public function translations(): iterable
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources('migration', \App\Core\Path::app('Modules/Migration/Resources/lang'));
    }

    public function middlewares(): iterable
    {
        return [];
    }

    public function views(): iterable
    {
        return [];
    }

    private function resolveAdapters(): array
    {
        return [
            new MyBbSourceAdapter(),
            new XenForoSourceAdapter(),
            new VBulletin34SourceAdapter(),
            new VBulletin56SourceAdapter(),
        ];
    }

    private function resolveConsumers(RegistrationContext $context): array
    {
        $writer = $context->has(DirectDatabaseWriterInterface::class) ? $context->get(DirectDatabaseWriterInterface::class) : new DirectDatabaseWriter();
        $idMapper = $context->has(MigrationIdMapRepositoryInterface::class) ? $context->get(MigrationIdMapRepositoryInterface::class) : null;
        $astConverter = $context->has(ContentAstConverter::class) ? $context->get(ContentAstConverter::class) : new ContentAstConverter($idMapper);

        return [
            new IdentityMigrationConsumer($writer, $idMapper),
            new ForumMigrationConsumer($writer, $idMapper, $astConverter),
            new MessagingMigrationConsumer($writer, $idMapper),
            new EngagementMigrationConsumer($writer, $idMapper),
            new ModerationMigrationConsumer($writer, $idMapper),
            new ExperienceMigrationConsumer($writer),
        ];
    }
}
