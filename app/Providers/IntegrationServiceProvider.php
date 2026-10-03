<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\AiModeratorInterface;
use App\Application\Contracts\AnnouncementRepositoryInterface;
use App\Application\Contracts\ChatbotNotifierInterface;
use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\FirewallManagerInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Application\Contracts\MaintenanceManagerInterface;
use App\Application\Contracts\MediaManagerInterface;
use App\Application\Contracts\EditorMediaServiceInterface;
use App\Application\Contracts\EmbedProviderRegistryInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Application\Contracts\RemoteImageImporterInterface;
use App\Application\Contracts\RichContentRendererInterface;
use App\Application\Contracts\RichEditorManagerInterface;
use App\Infrastructure\Services\Embed\EmbedProviderRegistry;
use App\Infrastructure\Services\Markdown\RichContentRenderer;
use App\Infrastructure\Services\Media\EditorMediaService;
use App\Infrastructure\Services\Media\RemoteImageImporter;
use App\Application\Contracts\SimilarTopicFinderInterface;
use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Application\Contracts\SystemMetricsProviderInterface;
use App\Application\Contracts\ThemeMarketplaceProviderInterface;
use App\Application\Contracts\WebPushManagerInterface;
use App\Core\ServiceProvider;
use App\Database\Connection;
use App\I18n\DateTimeFormatterInterface;
use App\I18n\IntlDateTimeFormatterAdapter;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use App\Infrastructure\Http\CurlHttpClient;
use App\Infrastructure\Services\DefaultAiModerator;
use App\Infrastructure\Services\DefaultAnnouncementRepository;
use App\Infrastructure\Services\DefaultChatbotNotifier;
use App\Infrastructure\Services\DefaultDirectMessageManager;
use App\Infrastructure\Services\DefaultFirewallManager;
use App\Infrastructure\Services\DefaultMaintenanceManager;
use App\Infrastructure\Services\DefaultMediaManager;
use App\Infrastructure\Services\DefaultRealtimeStreamProvider;
use App\Infrastructure\Services\DefaultRichEditorManager;
use App\Infrastructure\Services\DefaultSimilarTopicFinder;
use App\Infrastructure\Services\DefaultSpotlightSearchProvider;
use App\Infrastructure\Services\DefaultSystemMetricsProvider;
use App\Infrastructure\Services\DefaultWebPushManager;
use App\Plugins\PluginManager;
use App\Storage\FilesystemInterface;
use App\Storage\LocalDriver;
use App\Storage\S3CompatibleDriver;
use App\View\Theme\ThemeMarketplaceClient;

final class IntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(\App\View\Components\ComponentRegistry::class,
            static fn() => \App\View\Components\ComponentRegistry::getInstance());
        $this->container->singleton(\App\Application\Contracts\GraphQLExecutorInterface::class, \App\GraphQL\SchemaGraphQLExecutor::class);
        $this->container->singleton(HttpClientInterface::class, CurlHttpClient::class);
        $this->container->singleton(FilesystemInterface::class, function () {
            $config = (array) \App\Core\Config::get('filesystems', []);
            $driver = $config['default'] ?? 'local';
            $disks = is_array($config['disks'] ?? null) ? $config['disks'] : [];
            if ($driver === 's3') {
                return new S3CompatibleDriver(
                    is_array($disks['s3'] ?? null) ? $disks['s3'] : [],
                    $this->container->get(HttpClientInterface::class)
                );
            }

            $local = is_array($disks['local'] ?? null) ? $disks['local'] : [];
            return new LocalDriver(is_string($local['root'] ?? null) ? $local['root'] : null);
        });
        $this->container->singleton(ThemeMarketplaceProviderInterface::class, function () {
            return new ThemeMarketplaceClient(null, $this->container->get(HttpClientInterface::class));
        });
        $this->container->singleton(SystemMetricsProviderInterface::class, DefaultSystemMetricsProvider::class);
        $this->container->singleton(FirewallManagerInterface::class, DefaultFirewallManager::class);
        $this->container->singleton(MaintenanceManagerInterface::class, DefaultMaintenanceManager::class);
        $this->container->singleton(MediaManagerInterface::class, DefaultMediaManager::class);
        $this->container->singleton(AnnouncementRepositoryInterface::class, DefaultAnnouncementRepository::class);
        $this->container->singleton(SpotlightSearchProviderInterface::class, DefaultSpotlightSearchProvider::class);
        $this->container->singleton(AiModeratorInterface::class, DefaultAiModerator::class);
        $this->container->singleton(SimilarTopicFinderInterface::class, DefaultSimilarTopicFinder::class);
        $this->container->singleton(ChatbotNotifierInterface::class, DefaultChatbotNotifier::class);
        $this->container->singleton(WebPushManagerInterface::class, DefaultWebPushManager::class);
        $this->container->singleton(RealtimeStreamProviderInterface::class, DefaultRealtimeStreamProvider::class);
        $this->container->singleton(EmbedProviderRegistryInterface::class, EmbedProviderRegistry::class);
        $this->container->singleton(RichContentRendererInterface::class, RichContentRenderer::class);
        $this->container->singleton(EditorMediaServiceInterface::class, EditorMediaService::class);
        $this->container->singleton(RemoteImageImporterInterface::class, RemoteImageImporter::class);
        $this->container->singleton(RichEditorManagerInterface::class, DefaultRichEditorManager::class);
        $this->container->singleton(DirectMessageManagerInterface::class, DefaultDirectMessageManager::class);
        $this->container->singleton(\App\Application\Contracts\DiffRendererInterface::class, \App\Infrastructure\Services\DiffRenderer::class);
        $this->container->singleton(DateTimeFormatterInterface::class, function () {
            $repo = $this->container->has(LocalizationPolicyRepositoryInterface::class)
                ? $this->container->get(LocalizationPolicyRepositoryInterface::class)
                : null;
            return new IntlDateTimeFormatterAdapter($repo);
        });
        $this->container->singleton(PluginManager::class, function () {
            $pm = new PluginManager($this->container, $this->container->has(Connection::class) ? $this->container->get(Connection::class) : null);
            $pm->loadPlugins();
            $pm->bootPlugins();
            return $pm;
        });
        $this->container->singleton(\App\Core\Features\FeatureAvailabilityInterface::class, function () {
            return $this->container->get(PluginManager::class);
        });
        $this->container->singleton(
            \App\Core\Routing\Contracts\RouteParameterTransformerInterface::class,
            \App\Services\UserRouteParameterTransformer::class
        );
    }

    public function boot(): void
    {
    }
}
