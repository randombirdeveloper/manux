<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Service;

use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationSourceAdapterInterface;
use App\Modules\Migration\Domain\Contract\MigrationStepRepositoryInterface;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\DTO\CutoverReadinessResult;
use App\Modules\Migration\Domain\DTO\ValidationReport;
use App\Modules\Migration\Domain\Model\MigrationRun;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;
use App\Modules\Migration\Domain\ValueObject\MigrationSourceConfig;
use App\Modules\Migration\Infrastructure\Source\PdoSourceConnection;
use App\Modules\Migration\Infrastructure\Source\ScratchDatabaseManager;
use RuntimeException;

final class MigrationOrchestrator
{
    private array $adapters = [];

    public function __construct(
        private readonly MigrationRunRepositoryInterface $runRepo,
        private readonly MigrationStepRepositoryInterface $stepRepo,
        private readonly MigrationIdMapRepositoryInterface $idMapper,
        private readonly MigrationIssueRepositoryInterface $issueRepo,
        private readonly OneOffMigrationPipeline $pipeline,
        private readonly LowDowntimeDeltaPipeline $deltaPipeline,
        private readonly ValidationGateService $validationGate,
        private readonly RollbackService $rollbackService,
        private readonly PluginMatcherService $pluginMatcher,
        private readonly PluginQuarantineService $quarantineService,
        private readonly ScratchDatabaseManager $scratchDb,
        array $adapters = []
    ) {
        foreach ($adapters as $adapter) {
            if ($adapter instanceof MigrationSourceAdapterInterface) {
                $this->adapters[$adapter->getPlatformId()] = $adapter;
            }
        }
    }

    public function registerAdapter(MigrationSourceAdapterInterface $adapter): void
    {
        $this->adapters[$adapter->getPlatformId()] = $adapter;
    }

    public function createRun(int $tenantId, string $platform, string $mode, string $connType, array $srcConfig, ?int $userId = null): MigrationRun
    {
        $active = $this->runRepo->findLatestActiveByTenant($tenantId);
        if ($active !== null) {
            throw new RuntimeException("Another migration run is active for tenant {$tenantId} ({$active->run_uuid}).");
        }

        $run = new MigrationRun([
            'tenant_id' => $tenantId,
            'source_platform' => $platform,
            'mode' => $mode,
            'status' => 'draft',
            'source_connection_type' => $connType,
            'source_config_encrypted' => MigrationConfigCrypto::encrypt($srcConfig),
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->runRepo->save($run);
        return $run;
    }

    public function analyze(string $runUuid): array
    {
        $run = $this->getRunOrThrow($runUuid);
        $adapter = $this->getAdapterOrThrow($run->source_platform);
        $source = $this->createSourceConnection($run);

        try {
            $schema = $adapter->detectSchema($source);
            $inventory = $adapter->analyzeInventory($source);
            $matchedPlugins = $this->pluginMatcher->matchPlugins($inventory->pluginsFound, $schema->tablesFound, $adapter->getRuleCatalog());

            $run->status = 'analyzed';
            $run->setParsedStats(['counts' => $inventory->counts, 'estimated_disk_bytes' => $inventory->estimatedDiskBytes]);
            $this->runRepo->save($run);

            return [
                'schema' => $schema->toArray(),
                'inventory' => $inventory->toArray(),
                'plugin_matches' => array_map(fn ($p) => $p->toArray(), $matchedPlugins),
                'available_features' => $adapter->getSupportedEntities(),
            ];
        } finally {
            $source->disconnect();
        }
    }

    public function saveSelection(string $runUuid, array $selectedFeatures, array $pluginMatches = [], array $themeSettings = []): MigrationRun
    {
        $run = $this->getRunOrThrow($runUuid);
        $validated = $this->resolveFeatureDependencies($selectedFeatures);
        $run->setParsedTargetOptions(['features' => $validated, 'plugin_matches' => $pluginMatches, 'theme_settings' => $themeSettings]);
        $this->runRepo->save($run);
        return $run;
    }

    public function start(string $runUuid): bool
    {
        $run = $this->getRunOrThrow($runUuid);
        $adapter = $this->getAdapterOrThrow($run->source_platform);
        $source = $this->createSourceConnection($run);

        $run->status = 'running';
        $run->started_at = $run->started_at ?? date('Y-m-d H:i:s');
        $this->runRepo->save($run);

        $options = $run->getParsedTargetOptions();
        $features = (array)($options['features'] ?? $adapter->getSupportedEntities());
        $context = new MigrationExecutionContext($runUuid, $run->tenant_id, $run->source_platform, $run->mode);

        try {
            if ($run->mode === 'low_downtime') {
                $success = $this->deltaPipeline->executeInitialPass($runUuid, $features, $adapter, $source, $context);
            } else {
                $success = true;
                foreach ($features as $feat) {
                    $run->current_step = (string)$feat;
                    $this->runRepo->save($run);
                    if (!$this->pipeline->executeStep($runUuid, (string)$feat, $adapter, $source, $context)) {
                        $success = false;
                        break;
                    }
                }
            }

            $run->status = $success ? 'ready_for_cutover' : 'failed';
            if ($success) {
                $run->completed_at = date('Y-m-d H:i:s');
            }
            $this->runRepo->save($run);
            return $success;
        } finally {
            $source->disconnect();
        }
    }

    public function pause(string $runUuid): bool
    {
        $run = $this->getRunOrThrow($runUuid);
        if ($run->status === 'running') {
            $run->status = 'paused';
            $this->runRepo->save($run);
            return true;
        }
        return false;
    }

    public function resume(string $runUuid): bool
    {
        $run = $this->getRunOrThrow($runUuid);
        return in_array($run->status, ['paused', 'failed'], true) ? $this->start($runUuid) : false;
    }

    public function cancel(string $runUuid): bool
    {
        $run = $this->getRunOrThrow($runUuid);
        $run->status = 'cancelled';
        $this->runRepo->save($run);
        return true;
    }

    public function validate(string $runUuid): ValidationReport
    {
        $run = $this->getRunOrThrow($runUuid);
        $stats = $run->getParsedStats();
        return $this->validationGate->validateRun($runUuid, (array)($stats['counts'] ?? []));
    }

    public function cutover(string $runUuid): CutoverReadinessResult
    {
        $run = $this->getRunOrThrow($runUuid);
        $readiness = $this->validationGate->checkCutoverReadiness($runUuid);
        if ($readiness->ready) {
            $run->status = 'completed';
            $run->completed_at = date('Y-m-d H:i:s');
            $this->runRepo->save($run);
        }
        return $readiness;
    }

    public function rollback(string $runUuid): bool
    {
        $run = $this->getRunOrThrow($runUuid);
        return $this->rollbackService->rollback($runUuid, $run->tenant_id);
    }

    public function getStatus(string $runUuid): array
    {
        $run = $this->getRunOrThrow($runUuid);
        $steps = $this->stepRepo->listByRun($runUuid);
        return [
            'run' => [
                'run_uuid' => $run->run_uuid,
                'status' => $run->status,
                'platform' => $run->source_platform,
                'mode' => $run->mode,
                'current_step' => $run->current_step,
                'started_at' => $run->started_at,
                'completed_at' => $run->completed_at,
            ],
            'steps' => array_map(fn ($s) => [
                'key' => $s->step_key,
                'status' => $s->status,
                'total' => $s->total_items,
                'processed' => $s->processed_items,
                'failed' => $s->failed_items,
                'progress' => $s->getProgressPercentage(),
            ], $steps),
            'issues_count' => count($this->issueRepo->listByRun($runUuid)),
        ];
    }

    private function getRunOrThrow(string $runUuid): MigrationRun
    {
        $run = $this->runRepo->findByUuid($runUuid);
        if ($run === null) {
            throw new RuntimeException("Migration run not found: {$runUuid}");
        }
        return $run;
    }

    private function getAdapterOrThrow(string $platform): MigrationSourceAdapterInterface
    {
        $adapter = $this->adapters[$platform] ?? null;
        if ($adapter === null) {
            throw new RuntimeException("No migration source adapter registered for platform: {$platform}");
        }
        return $adapter;
    }

    private function createSourceConnection(MigrationRun $run): SourceConnectionInterface
    {
        $configData = MigrationConfigCrypto::decrypt((string)$run->source_config_encrypted);
        $config = MigrationSourceConfig::fromArray($configData);

        if ($config->connectionType === 'upload_dump') {
            return $this->scratchDb->createFromDump((string)$config->sqlDumpPath, $run->run_uuid, $config->tablePrefix);
        }

        return PdoSourceConnection::createFromConfig(
            $config->host,
            $config->port,
            $config->database,
            $config->username,
            $config->password,
            $config->charset,
            $config->tablePrefix,
            $config->useTls,
            $config->tlsCa
        );
    }

    private function resolveFeatureDependencies(array $selectedFeatures): array
    {
        $deps = [
            'posts' => ['threads', 'users'],
            'threads' => ['forums', 'users'],
            'direct_messages' => ['users'],
            'attachments' => ['users'],
            'polls' => ['threads'],
            'reactions' => ['posts', 'users'],
            'subscriptions' => ['threads', 'users'],
            'moderation' => ['users'],
        ];

        $resolved = $selectedFeatures;
        foreach ($selectedFeatures as $feat) {
            if (isset($deps[$feat])) {
                foreach ($deps[$feat] as $prereq) {
                    if (!in_array($prereq, $resolved, true)) {
                        $resolved[] = $prereq;
                    }
                }
            }
        }
        return array_values(array_unique($resolved));
    }
}
