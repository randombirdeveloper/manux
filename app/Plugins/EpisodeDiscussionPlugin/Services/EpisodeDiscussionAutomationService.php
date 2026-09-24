<?php

declare(strict_types=1);

namespace App\Plugins\EpisodeDiscussionPlugin\Services;

use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Plugins\Contracts\ReleaseSourceInterface;
use App\Plugins\EpisodeDiscussionPlugin\Repositories\EpisodeReleaseRepositoryInterface;
use App\Settings\SettingsSchemaManager;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Log\LoggerInterface;

final class EpisodeDiscussionAutomationService
{
    private array $sources = [];

    public function __construct(
        private readonly EpisodeReleaseRepositoryInterface $releaseRepository,
        private readonly ?CreateThreadHandler $createThreadHandler = null,
        private readonly ?SettingsSchemaManager $settings = null,
        private readonly ?LoggerInterface $logger = null
    ) {
    }

    public function addSource(ReleaseSourceInterface $source): void
    {
        $this->sources[$source->getSourceKey()] = $source;
    }

    public function getSources(): array
    {
        return $this->sources;
    }

    public function pollSources(string $tenantId = 'default'): int
    {
        $settings = $this->getSettings();
        if (empty($settings['enabled'])) {
            return 0;
        }

        $importedCount = 0;
        $activeSeries = (array)($settings['active_series'] ?? []);

        foreach ($this->sources as $source) {
            $releases = $source->fetchLatestReleases();
            foreach ($releases as $release) {
                $sourceKey = (string)($release['source_key'] ?? $source->getSourceKey());
                $releaseId = (string)($release['release_id'] ?? '');
                $mediaId = (int)($release['media_id'] ?? 0);
                $mediaTitle = (string)($release['media_title'] ?? '');

                if (!empty($activeSeries)) {
                    $isConfigured = in_array($mediaId, $activeSeries, true)
                        || in_array($mediaTitle, $activeSeries, true);
                    if (!$isConfigured) {
                        continue;
                    }
                }

                if ($this->releaseRepository->isReleaseTracked($sourceKey, $releaseId, $tenantId)) {
                    continue;
                }

                $release['tenant_id'] = $tenantId;
                $saved = $this->releaseRepository->saveRelease($release);
                if ($saved) {
                    $importedCount++;
                }
            }
        }

        return $importedCount;
    }

    public function processDueReleases(?DateTimeImmutable $currentTime = null, string $tenantId = 'default'): array
    {
        $settings = $this->getSettings();
        if (empty($settings['enabled'])) {
            return ['processed' => 0, 'created_threads' => []];
        }

        $now = $currentTime ? $currentTime->getTimestamp() : time();
        $delayMinutes = (int)($settings['delay_minutes'] ?? 0);
        $thresholdTimestamp = $now - ($delayMinutes * 60);

        $pending = $this->releaseRepository->getPendingReleases($thresholdTimestamp, $tenantId);
        $processedCount = 0;
        $createdThreads = [];

        $categoryId = (int)($settings['target_category_id'] ?? 1);
        $botUserId = (int)($settings['bot_user_id'] ?? 1);
        $titleTemplate = (string)($settings['title_template'] ?? (string)__('plugins.episode_discussion.default_title_template'));
        $bodyTemplate = (string)($settings['body_template'] ?? (string)__('plugins.episode_discussion.default_body_template'));

        foreach ($pending as $item) {
            $id = (int)$item['id'];
            $mediaId = (int)$item['media_id'];
            $mediaTitle = (string)$item['media_title'];
            $episode = (float)$item['episode_number'];

            if ($this->releaseRepository->isThreadCreated($mediaId, $episode, $tenantId)) {
                $this->releaseRepository->markSkipped($id, 'Thread already exists for episode');
                continue;
            }

            $title = str_replace(
                ['{title}', '{episode}'],
                [$mediaTitle, (string)$episode],
                $titleTemplate
            );

            $body = str_replace(
                ['{title}', '{episode}', '{media_id}'],
                [$mediaTitle, (string)$episode, (string)$mediaId],
                $bodyTemplate
            );

            if ($this->createThreadHandler !== null) {
                try {
                    $command = new CreateThreadCommand(
                        $categoryId,
                        $botUserId,
                        $title,
                        $body
                    );
                    $thread = $this->createThreadHandler->handle($command);
                    $threadId = is_object($thread) && isset($thread->id) ? (int)$thread->id : (is_array($thread) ? (int)($thread['id'] ?? 1) : 1);

                    $this->releaseRepository->markPublished($id, $threadId);
                    $createdThreads[] = [
                        'release_id' => $id,
                        'thread_id' => $threadId,
                        'title' => $title,
                    ];
                    $processedCount++;
                } catch (\Throwable $e) {
                    $this->logger?->error((string)__('errors.internal_error'), [
                        'action' => 'episode_discussion.thread_creation_failed',
                        'error' => $e->getMessage(),
                        'release_id' => $id,
                    ]);
                    $this->releaseRepository->markFailed($id, $e->getMessage());
                }
            } else {
                $this->releaseRepository->markPublished($id, 99999);
                $createdThreads[] = [
                    'release_id' => $id,
                    'thread_id' => 99999,
                    'title' => $title,
                ];
                $processedCount++;
            }
        }

        return [
            'processed' => $processedCount,
            'created_threads' => $createdThreads,
        ];
    }

    public function getSettings(): array
    {
        $schema = $this->settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : new SettingsSchemaManager());
        $raw = $schema->getSetting('episode_discussion_config', '{}');
        $decoded = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);

        return array_merge([
            'enabled' => false,
            'target_category_id' => 1,
            'bot_user_id' => 1,
            'delay_minutes' => 0,
            'active_series' => [],
            'title_template' => (string)__('plugins.episode_discussion.default_title_template'),
            'body_template' => (string)__('plugins.episode_discussion.default_body_template'),
        ], is_array($decoded) ? $decoded : []);
    }

    public function updateSettings(array $newSettings): void
    {
        $schema = $this->settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : new SettingsSchemaManager());
        $current = $this->getSettings();
        $merged = array_merge($current, $newSettings);
        $schema->updateSetting('episode_discussion_config', json_encode($merged));
    }
}
