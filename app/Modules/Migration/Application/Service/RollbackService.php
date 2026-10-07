<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Service;

use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;
use App\Modules\Migration\Domain\Contract\MigrationArtifactRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationFeatureConsumerInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationStepRepositoryInterface;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;
use App\Modules\Migration\Infrastructure\Persistence\DirectDatabaseWriter;

final class RollbackService
{
    public function __construct(
        private readonly MigrationRunRepositoryInterface $runRepo,
        private readonly MigrationIdMapRepositoryInterface $idMapper,
        private readonly MigrationStepRepositoryInterface $stepRepo,
        private readonly ?MigrationArtifactRepositoryInterface $artifactRepo = null,
        private readonly ?DirectDatabaseWriterInterface $writer = null,
        private readonly array $consumers = []
    ) {
    }

    public function rollback(string $runUuid, int $tenantId = 1): bool
    {
        $run = $this->runRepo->findByUuid($runUuid);
        if ($run === null) {
            return false;
        }

        $context = new MigrationExecutionContext(
            $runUuid,
            $tenantId,
            $run->source_platform,
            $run->mode
        );

        $reversedConsumers = array_reverse($this->consumers);
        foreach ($reversedConsumers as $consumer) {
            if ($consumer instanceof MigrationFeatureConsumerInterface) {
                try {
                    $consumer->rollback($context);
                } catch (\Throwable $e) {
                    error_log('[migration] ' . $e->getMessage());
                }
            }
        }

        $this->cleanupDatabaseRecords($runUuid);

        $this->idMapper->deleteByRun($runUuid);
        $this->stepRepo->deleteByRun($runUuid);

        $run->status = 'rolled_back';
        $run->updated_at = date('Y-m-d H:i:s');
        $this->runRepo->save($run);

        return true;
    }

    private function cleanupDatabaseRecords(string $runUuid): void
    {
        $dbWriter = $this->writer ?? new DirectDatabaseWriter();

        $tables = [
            'legacy_user_passwords' => ['user', 'user_id'],
            'post_reactions' => ['reaction', 'id'],
            'poll_options' => ['poll_option', 'id'],
            'polls' => ['poll', 'id'],
            'attachments' => ['attachment', 'id'],
            'direct_messages' => ['dm_message', 'id'],
            'dm_conversations' => ['dm_conversation', 'id'],
            'posts' => ['post', 'id'],
            'threads' => ['thread', 'id'],
            'categories' => ['category', 'id'],
            'users' => ['user', 'id'],
        ];

        foreach ($tables as $table => $config) {
            [$entityType, $idColumn] = $config;
            try {
                $mappings = $this->idMapper->listMappings($runUuid, $entityType, 100000);
                if (!empty($mappings)) {
                    $targetIds = array_map(fn ($m) => (string)$m->target_id, $mappings);
                    $targetIds = array_filter($targetIds, fn ($id) => is_numeric($id) && (int)$id > 1);

                    if (!empty($targetIds)) {
                        $dbWriter->deleteByIds($table, $targetIds, $idColumn);
                    }
                }
            } catch (\Throwable $e) {
                error_log('[migration] ' . $e->getMessage());
            }
        }
    }
}
