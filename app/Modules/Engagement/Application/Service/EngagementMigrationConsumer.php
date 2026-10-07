<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;
use App\Modules\Migration\Domain\Contract\MigrationFeatureConsumerInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\DTO\BatchImportResult;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;
use App\Modules\Migration\Infrastructure\Persistence\DirectDatabaseWriter;

final class EngagementMigrationConsumer implements MigrationFeatureConsumerInterface
{
    private DirectDatabaseWriterInterface $writer;
    private ?MigrationIdMapRepositoryInterface $idMapper;

    public function __construct(
        ?DirectDatabaseWriterInterface $writer = null,
        ?MigrationIdMapRepositoryInterface $idMapper = null
    ) {
        $this->writer = $writer ?? new DirectDatabaseWriter();
        $this->idMapper = $idMapper;
    }

    public function getConsumerId(): string
    {
        return 'engagement';
    }

    public function getSupportedFeatures(): array
    {
        return ['reactions', 'badges'];
    }

    public function validatePreconditions(MigrationExecutionContext $context): array
    {
        return [];
    }

    public function importBatch(string $feature, array $records, MigrationExecutionContext $context): BatchImportResult
    {
        if (empty($records)) {
            return BatchImportResult::success(0);
        }

        $imported = 0;
        $failed = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($records as $rec) {
            try {
                $targetUserId = $this->idMapper?->findTargetId($context->runUuid, 'users', (string)($rec['user_id'] ?? ''));
                $targetPostId = $this->idMapper?->findTargetId($context->runUuid, 'posts', (string)($rec['post_id'] ?? ''));

                if ($targetUserId === null || $targetPostId === null) {
                    continue;
                }

                $this->writer->insert('post_reactions', [
                    'tenant_id' => $context->tenantId,
                    'post_id' => (int)$targetPostId,
                    'user_id' => (int)$targetUserId,
                    'reaction_type' => (string)($rec['reaction_type'] ?? 'like'),
                    'created_at' => isset($rec['dateline']) ? date('Y-m-d H:i:s', (int)$rec['dateline']) : $now,
                ]);
                $imported++;
            } catch (\Throwable $e) {
                error_log('[migration] ' . $e->getMessage());
                $failed++;
            }
        }

        return new BatchImportResult($imported, 0, $failed, []);
    }

    public function rollback(MigrationExecutionContext $context): void
    {
        if ($this->idMapper !== null) {
            $postIds = array_map(fn ($m) => (string)$m->target_id, $this->idMapper->listMappings($context->runUuid, 'posts', 100000));
            $this->writer->deleteByIds('post_reactions', $postIds, 'post_id');
        }
    }
}
