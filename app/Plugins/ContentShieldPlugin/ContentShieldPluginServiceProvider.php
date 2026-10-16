<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Path;
use App\Core\Routing\RouteFileLoader;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use Framework\Contracts\Extension\ExtensionConfigSchemaInterface;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class ContentShieldPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface, ExtensionConfigSchemaInterface
{
    public function migrations(): array
    {
        return [
            \App\Plugins\ContentShieldPlugin\Infrastructure\Migrations\CreateContentShieldTables::class,
        ];
    }

    public function getConfigSchema(): array
    {
        return [
            'default_action' => [
                'type' => 'select',
                'label' => 'content_shield.config_default_action',
                'options' => ['warning_card', 'blur_mask', 'auto_flag'],
                'default' => 'warning_card',
            ],
            'auto_blur_threshold' => [
                'type' => 'number',
                'label' => 'content_shield.config_blur_threshold',
                'default' => 40,
            ],
        ];
    }

    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('content_shield', FeatureType::PLUGIN, self::class, 115);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface::class, function () use ($context) {
            $conn = $context->has(\App\Database\Connection::class) ? $context->get(\App\Database\Connection::class) : null;
            return new \App\Plugins\ContentShieldPlugin\Infrastructure\Persistence\PdoShieldRepository($conn);
        });

        $context->singleton(\App\Plugins\ContentShieldPlugin\Services\ContentNormalizer::class, function () {
            return new \App\Plugins\ContentShieldPlugin\Services\ContentNormalizer();
        });

        $context->singleton(\App\Plugins\ContentShieldPlugin\Services\WhitelistManager::class, function () use ($context) {
            return new \App\Plugins\ContentShieldPlugin\Services\WhitelistManager($context->get(\App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface::class));
        });

        $context->singleton(\App\Plugins\ContentShieldPlugin\Services\ProfanityDetector::class, function () use ($context) {
            return new \App\Plugins\ContentShieldPlugin\Services\ProfanityDetector(
                $context->get(\App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface::class),
                $context->get(\App\Plugins\ContentShieldPlugin\Services\ContentNormalizer::class),
                $context->get(\App\Plugins\ContentShieldPlugin\Services\WhitelistManager::class)
            );
        });

        $context->singleton(\App\Plugins\ContentShieldPlugin\Services\CardRenderer::class, function () {
            return new \App\Plugins\ContentShieldPlugin\Services\CardRenderer();
        });

        $context->singleton(\App\Plugins\ContentShieldPlugin\Controllers\AdminContentShieldController::class, function () use ($context) {
            return new \App\Plugins\ContentShieldPlugin\Controllers\AdminContentShieldController(
                $context->get(\App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface::class),
                $context->has(\App\View\TemplateEngine::class) ? $context->get(\App\View\TemplateEngine::class) : null
            );
        });

        $context->singleton(\App\Plugins\ContentShieldPlugin\Controllers\ContentShieldApiController::class, function () use ($context) {
            return new \App\Plugins\ContentShieldPlugin\Controllers\ContentShieldApiController(
                $context->get(\App\Plugins\ContentShieldPlugin\Services\ProfanityDetector::class),
                $context->get(\App\Plugins\ContentShieldPlugin\Services\ContentNormalizer::class),
                $context->get(\App\Plugins\ContentShieldPlugin\Services\CardRenderer::class),
                $context->get(\App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface::class)
            );
        });
    }

    public function boot(RuntimeContext $context): void
    {
        ContentShieldPlugin::setAttached(true);

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('content_shield_head', function (): string {
            if (!ContentShieldPlugin::isAttached()) {
                return '';
            }
            return '<link rel="stylesheet" href="/assets/plugins/content-shield/css/content-shield.css">' . "\n" .
                   '<script defer src="/assets/plugins/content-shield/js/content-shield.js"></script>' . "\n";
        });

        $detector = $context->has(\App\Plugins\ContentShieldPlugin\Services\ProfanityDetector::class) ? $context->get(\App\Plugins\ContentShieldPlugin\Services\ProfanityDetector::class) : null;
        $renderer = $context->has(\App\Plugins\ContentShieldPlugin\Services\CardRenderer::class) ? $context->get(\App\Plugins\ContentShieldPlugin\Services\CardRenderer::class) : null;
        $repository = $context->has(\App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface::class) ? $context->get(\App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface::class) : null;

        if ($detector !== null && $renderer !== null) {
            \App\Events\Hook::addFilter('post.content.filter', function (string $content, array $ctx = []) use ($detector, $renderer, $repository): string {
                if (!ContentShieldPlugin::isAttached()) {
                    return $content;
                }
                $tenantId = (string)($ctx['tenant_id'] ?? 'default');
                $postId = (int)($ctx['post_id'] ?? 0);
                $userId = isset($ctx['user_id']) ? (int)$ctx['user_id'] : null;

                $scanResult = $detector->scan($content, $tenantId);
                if (!$scanResult->detected) {
                    return $content;
                }

                if ($repository !== null && $postId > 0) {
                    try {
                        $matchedRule = !empty($scanResult->matches[0]['rule']) ? $scanResult->matches[0]['rule'] : null;
                        $incident = new \App\Plugins\ContentShieldPlugin\Domain\ShieldIncident(
                            tenantId: $tenantId,
                            contentType: 'post',
                            contentId: $postId,
                            userId: $userId,
                            matchedRuleId: $matchedRule ? $matchedRule->id : null,
                            matchedWord: implode(', ', $scanResult->matchedWords),
                            originalSnippet: mb_substr(strip_tags($content), 0, 200, 'UTF-8'),
                            actionTaken: $scanResult->suggestedAction,
                            status: 'flagged'
                        );
                        $repository->saveIncident($incident);
                    } catch (\Throwable $e) {
                        error_log($e->getMessage());
                    }
                }

                return $renderer->render($content, $scanResult, 'post-' . $postId);
            }, 20, 'content_shield');

            \App\Events\Hook::addFilter('blog.comment.content.filter', function (string $content, array $ctx = []) use ($detector, $renderer): string {
                if (!ContentShieldPlugin::isAttached()) {
                    return $content;
                }
                $tenantId = (string)($ctx['tenant_id'] ?? 'default');
                $commentId = (int)($ctx['comment_id'] ?? 0);

                $scanResult = $detector->scan($content, $tenantId);
                if (!$scanResult->detected) {
                    return $content;
                }

                return $renderer->render($content, $scanResult, 'comment-' . $commentId);
            }, 20, 'content_shield');
        }
    }

    public function routes(): array
    {
        return array_merge(
            RouteFileLoader::load(Path::plugin('ContentShieldPlugin', 'Infrastructure/Http/Routes/web.php'), RouteScope::WEB, 'content_shield'),
            RouteFileLoader::load(Path::plugin('ContentShieldPlugin', 'Infrastructure/Http/Routes/api.php'), RouteScope::API, 'content_shield')
        );
    }

    public function translations(): array
    {
        $sources = [];
        $locales = function_exists('supported_locales') ? supported_locales() : ['tr', 'en', 'de'];
        foreach ($locales as $locale) {
            $dir = Path::plugin('ContentShieldPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('content_shield', $locale, $group, [], $file);
                }
            }
        }

        return $sources;
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = Path::plugin('ContentShieldPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [
                new ViewSource('content_shield', 'plugin.content_shield', $viewDir, [
                    'admin/index',
                    'admin/rules',
                    'admin/whitelist',
                    'admin/sandbox',
                    'cards/warning_card',
                    'cards/blurred_content',
                ]),
            ];
        }

        return [];
    }
}
