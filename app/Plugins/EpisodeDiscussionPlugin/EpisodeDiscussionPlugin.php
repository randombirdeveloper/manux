<?php

declare(strict_types=1);

namespace App\Plugins\EpisodeDiscussionPlugin;

use App\Core\Container;
use App\Plugins\Contracts\ScheduledTaskContributorInterface;
use App\Plugins\EpisodeDiscussionPlugin\Migrations\CreateEpisodeReleasesTable;
use App\Plugins\EpisodeDiscussionPlugin\Services\EpisodeDiscussionAutomationService;

final class EpisodeDiscussionPlugin implements ScheduledTaskContributorInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.episode_discussion.name');
    }

    public function getSlug(): string
    {
        return 'episode-discussion';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.episode_discussion.author');
    }

    public function getDescription(): string
    {
        return __('plugins.episode_discussion.description');
    }

    public function register(Container $container): void
    {
        (new EpisodeDiscussionPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
    }

    public function attach(?Container $container = null): void
    {
        self::$attached = true;
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [
            CreateEpisodeReleasesTable::class,
        ];
    }

    public function getScheduledTasks(): array
    {
        return [
            'scan_releases' => [
                'expression' => '*/15 * * * *',
                'handler' => function (?Container $container = null): array {
                    if (!self::$attached) {
                        return ['status' => 'skipped', 'reason' => 'detached'];
                    }

                    $c = $container ?? (function_exists('app') ? app() : new Container());
                    if ($c->has(EpisodeDiscussionAutomationService::class)) {
                        $service = $c->get(EpisodeDiscussionAutomationService::class);
                        $polled = $service->pollSources();
                        $res = $service->processDueReleases();
                        return [
                            'status' => 'ok',
                            'polled' => $polled,
                            'processed' => $res['processed'] ?? 0,
                            'created_threads' => $res['created_threads'] ?? [],
                        ];
                    }

                    return ['status' => 'ok', 'processed' => 0];
                },
            ],
        ];
    }
}
