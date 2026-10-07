<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Application\Service;

use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;
use App\Modules\Migration\Domain\Contract\MigrationFeatureConsumerInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\DTO\BatchImportResult;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;
use App\Modules\Migration\Infrastructure\Persistence\DirectDatabaseWriter;

final class MessagingMigrationConsumer implements MigrationFeatureConsumerInterface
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
        return 'messaging';
    }

    public function getSupportedFeatures(): array
    {
        return ['direct_messages'];
    }

    public function validatePreconditions(MigrationExecutionContext $context): array
    {
        return [];
    }

    public function importBatch(string $feature, array $records, MigrationExecutionContext $context): BatchImportResult
    {
        if ($feature !== 'direct_messages' || empty($records)) {
            return BatchImportResult::success(0);
        }

        $imported = 0;
        $failed = 0;
        $issues = [];
        $mappings = [];
        $now = date('Y-m-d H:i:s');

        foreach ($records as $rec) {
            $sourceId = (string)($rec['source_id'] ?? '');
            $fromId = (string)($rec['from_user_id'] ?? '');
            $message = trim((string)($rec['message'] ?? ''));

            try {
                $targetFrom = $this->idMapper?->findTargetId($context->runUuid, 'users', $fromId) ?? '1';
                $title = trim((string)($rec['subject'] ?? '')) ?: 'Direct Message ' . $sourceId;

                $convId = (string)$this->writer->insert('conversations', [
                    'tenant_id' => $context->tenantId,
                    'created_by' => (int)$targetFrom,
                    'title' => $title,
                    'created_at' => isset($rec['dateline']) ? date('Y-m-d H:i:s', (int)$rec['dateline']) : $now,
                    'updated_at' => $now,
                ]);

                $msgId = (string)$this->writer->insert('conversation_messages', [
                    'conversation_id' => (int)$convId,
                    'user_id' => (int)$targetFrom,
                    'body' => $message,
                    'created_at' => isset($rec['dateline']) ? date('Y-m-d H:i:s', (int)$rec['dateline']) : $now,
                ]);

                $mappings[] = ['source_id' => $sourceId, 'target_id' => $msgId, 'metadata' => []];
                $imported++;
            } catch (\Throwable $e) {
                $failed++;
                $issues[] = ['severity' => 'error', 'code' => 'DM_IMPORT_ERR', 'message' => $e->getMessage(), 'source_id' => $sourceId];
            }
        }

        if ($this->idMapper !== null && !empty($mappings)) {
            $this->idMapper->recordBatch($context->runUuid, $context->tenantId, 'direct_messages', $mappings);
        }

        return new BatchImportResult($imported, 0, $failed, $issues);
    }

    public function rollback(MigrationExecutionContext $context): void
    {
        if ($this->idMapper !== null) {
            $msgIds = array_map(fn ($m) => (string)$m->target_id, $this->idMapper->listMappings($context->runUuid, 'direct_messages', 100000));
            $this->writer->deleteByIds('conversation_messages', $msgIds);
        }
    }
}
