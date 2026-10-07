<?php

declare(strict_types=1);

namespace App\Modules\Moderation\Application\Service;

use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;
use App\Modules\Migration\Domain\Contract\MigrationFeatureConsumerInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\DTO\BatchImportResult;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;
use App\Modules\Migration\Infrastructure\Persistence\DirectDatabaseWriter;

final class ModerationMigrationConsumer implements MigrationFeatureConsumerInterface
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
        return 'moderation';
    }

    public function getSupportedFeatures(): array
    {
        return ['moderation'];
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
                if ($targetUserId === null) {
                    continue;
                }

                $this->writer->update('users', ['status' => 'banned'], '`id` = ?', [(int)$targetUserId]);

                $this->writer->insert('audit_logs', [
                    'user_id' => (int)$targetUserId,
                    'action' => 'user.banned_legacy_migration',
                    'ip_address' => '127.0.0.1',
                    'details' => json_encode(['reason' => (string)($rec['reason'] ?? 'Legacy ban')]),
                    'created_at' => isset($rec['dateline']) ? date('Y-m-d H:i:s', (int)$rec['dateline']) : $now,
                ]);
                $imported++;
            } catch (\Throwable) {
                $failed++;
            }
        }

        return new BatchImportResult($imported, 0, $failed, []);
    }

    public function rollback(MigrationExecutionContext $context): void
    {
        if ($this->idMapper !== null) {
            $mappings = $this->idMapper->listMappings($context->runUuid, 'users', 10000);
            $userTargetIds = array_map(fn ($m) => (string)$m->target_id, $mappings);
            if (!empty($userTargetIds)) {
                $this->writer->updateByIds('users', ['status' => 'active'], $userTargetIds);
            }
        }
    }
}
