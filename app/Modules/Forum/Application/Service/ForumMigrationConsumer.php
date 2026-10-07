<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Service;

use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;
use App\Modules\Migration\Application\Service\ContentAstConverter;
use App\Modules\Migration\Domain\Contract\MigrationFeatureConsumerInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\DTO\BatchImportResult;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;
use App\Modules\Migration\Infrastructure\Persistence\DirectDatabaseWriter;

final class ForumMigrationConsumer implements MigrationFeatureConsumerInterface
{
    private DirectDatabaseWriterInterface $writer;
    private ?MigrationIdMapRepositoryInterface $idMapper;
    private ContentAstConverter $converter;

    public function __construct(
        ?DirectDatabaseWriterInterface $writer = null,
        ?MigrationIdMapRepositoryInterface $idMapper = null,
        ?ContentAstConverter $converter = null
    ) {
        $this->writer = $writer ?? new DirectDatabaseWriter();
        $this->idMapper = $idMapper;
        $this->converter = $converter ?? new ContentAstConverter($idMapper);
    }

    public function getConsumerId(): string
    {
        return 'forum';
    }

    public function getSupportedFeatures(): array
    {
        return ['forums', 'threads', 'posts', 'polls', 'subscriptions'];
    }

    public function validatePreconditions(MigrationExecutionContext $context): array
    {
        return [];
    }

    public function importBatch(string $feature, array $records, MigrationExecutionContext $context): BatchImportResult
    {
        return match ($feature) {
            'forums' => $this->importForums($records, $context),
            'threads' => $this->importThreads($records, $context),
            'posts' => $this->importPosts($records, $context),
            'polls' => $this->importPolls($records, $context),
            'subscriptions' => $this->importSubscriptions($records, $context),
            default => BatchImportResult::success(0),
        };
    }

    private function importForums(array $records, MigrationExecutionContext $context): BatchImportResult
    {
        $imported = 0;
        $failed = 0;
        $issues = [];
        $mappings = [];
        $now = date('Y-m-d H:i:s');

        foreach ($records as $rec) {
            $sourceId = (string)($rec['source_id'] ?? '');
            $name = trim((string)($rec['name'] ?? ''));
            if ($name === '') {
                $failed++;
                continue;
            }

            try {
                $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $name)) ?: 'forum-' . $sourceId;
                $catData = [
                    'tenant_id' => $context->tenantId,
                    'name' => $name,
                    'slug' => $slug . '-' . substr(md5($sourceId), 0, 4),
                    'description' => (string)($rec['description'] ?? ''),
                    'parent_id' => null,
                    'is_active' => (int)($rec['is_active'] ?? 1),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $targetId = (string)$this->writer->insert('categories', $catData);
                $mappings[] = ['source_id' => $sourceId, 'target_id' => $targetId, 'metadata' => []];
                $imported++;
            } catch (\Throwable $e) {
                $failed++;
                $issues[] = ['severity' => 'error', 'code' => 'FORUM_IMPORT_ERR', 'message' => $e->getMessage(), 'source_id' => $sourceId];
            }
        }

        if ($this->idMapper !== null && !empty($mappings)) {
            $this->idMapper->recordBatch($context->runUuid, $context->tenantId, 'forums', $mappings);
        }

        return new BatchImportResult($imported, 0, $failed, $issues);
    }

    private function importThreads(array $records, MigrationExecutionContext $context): BatchImportResult
    {
        $imported = 0;
        $failed = 0;
        $issues = [];
        $mappings = [];
        $now = date('Y-m-d H:i:s');

        foreach ($records as $rec) {
            $sourceId = (string)($rec['source_id'] ?? '');
            $title = trim((string)($rec['title'] ?? ''));
            if ($title === '') {
                $failed++;
                continue;
            }

            try {
                $targetCatId = $this->idMapper?->findTargetId($context->runUuid, 'forums', (string)($rec['forum_id'] ?? '')) ?? '1';
                $targetUserId = $this->idMapper?->findTargetId($context->runUuid, 'users', (string)($rec['user_id'] ?? '')) ?? '1';
                $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $title)) ?: 'thread-' . $sourceId;

                $threadData = [
                    'tenant_id' => $context->tenantId,
                    'category_id' => (int)$targetCatId,
                    'user_id' => (int)$targetUserId,
                    'title' => $title,
                    'slug' => $slug . '-' . substr(md5($sourceId), 0, 6),
                    'content' => '',
                    'views_count' => (int)($rec['views'] ?? 0),
                    'posts_count' => (int)($rec['replies'] ?? 0),
                    'is_pinned' => (int)($rec['sticky'] ?? 0),
                    'is_locked' => (int)($rec['closed'] ?? 0),
                    'created_at' => isset($rec['dateline']) ? date('Y-m-d H:i:s', (int)$rec['dateline']) : $now,
                    'updated_at' => isset($rec['lastpost']) ? date('Y-m-d H:i:s', (int)$rec['lastpost']) : $now,
                ];

                $targetId = (string)$this->writer->insert('threads', $threadData);
                $mappings[] = ['source_id' => $sourceId, 'target_id' => $targetId, 'metadata' => []];
                $imported++;
            } catch (\Throwable $e) {
                $failed++;
                $issues[] = ['severity' => 'error', 'code' => 'THREAD_IMPORT_ERR', 'message' => $e->getMessage(), 'source_id' => $sourceId];
            }
        }

        if ($this->idMapper !== null && !empty($mappings)) {
            $this->idMapper->recordBatch($context->runUuid, $context->tenantId, 'threads', $mappings);
        }

        return new BatchImportResult($imported, 0, $failed, $issues);
    }

    private function importPosts(array $records, MigrationExecutionContext $context): BatchImportResult
    {
        $imported = 0;
        $failed = 0;
        $issues = [];
        $mappings = [];
        $now = date('Y-m-d H:i:s');

        foreach ($records as $rec) {
            $sourceId = (string)($rec['source_id'] ?? '');
            $message = (string)($rec['message'] ?? '');

            try {
                $targetThreadId = $this->idMapper?->findTargetId($context->runUuid, 'threads', (string)($rec['thread_id'] ?? ''));
                if ($targetThreadId === null) {
                    $failed++;
                    continue;
                }

                $targetUserId = $this->idMapper?->findTargetId($context->runUuid, 'users', (string)($rec['user_id'] ?? '')) ?? '1';
                $converted = $this->converter->convert($message, $context->runUuid);

                $postData = [
                    'tenant_id' => $context->tenantId,
                    'thread_id' => (int)$targetThreadId,
                    'user_id' => (int)$targetUserId,
                    'content' => $converted['markdown'],
                    'ip_address' => (string)($rec['ipaddress'] ?? '0.0.0.0'),
                    'created_at' => isset($rec['dateline']) ? date('Y-m-d H:i:s', (int)$rec['dateline']) : $now,
                    'updated_at' => $now,
                ];

                $targetId = (string)$this->writer->insert('posts', $postData);
                $mappings[] = ['source_id' => $sourceId, 'target_id' => $targetId, 'metadata' => []];
                $imported++;
            } catch (\Throwable $e) {
                $failed++;
                $issues[] = ['severity' => 'error', 'code' => 'POST_IMPORT_ERR', 'message' => $e->getMessage(), 'source_id' => $sourceId];
            }
        }

        if ($this->idMapper !== null && !empty($mappings)) {
            $this->idMapper->recordBatch($context->runUuid, $context->tenantId, 'posts', $mappings);
        }

        return new BatchImportResult($imported, 0, $failed, $issues);
    }

    private function importPolls(array $records, MigrationExecutionContext $context): BatchImportResult
    {
        $imported = 0;
        $failed = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($records as $rec) {
            try {
                $targetThreadId = $this->idMapper?->findTargetId($context->runUuid, 'threads', (string)($rec['thread_id'] ?? ''));
                if ($targetThreadId === null) {
                    continue;
                }

                $this->writer->insert('polls', [
                    'tenant_id' => $context->tenantId,
                    'thread_id' => (int)$targetThreadId,
                    'question' => (string)($rec['question'] ?? ''),
                    'is_multiple_choice' => (int)($rec['multiple'] ?? 0),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $imported++;
            } catch (\Throwable $e) {
                error_log('[migration] ' . $e->getMessage());
                $failed++;
            }
        }

        return new BatchImportResult($imported, 0, $failed, []);
    }

    private function importSubscriptions(array $records, MigrationExecutionContext $context): BatchImportResult
    {
        $imported = 0;
        $failed = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($records as $rec) {
            try {
                $targetThreadId = $this->idMapper?->findTargetId($context->runUuid, 'threads', (string)($rec['thread_id'] ?? ''));
                $targetUserId = $this->idMapper?->findTargetId($context->runUuid, 'users', (string)($rec['user_id'] ?? ''));
                if ($targetThreadId === null || $targetUserId === null) {
                    continue;
                }

                $this->writer->insert('thread_subscriptions', [
                    'tenant_id' => $context->tenantId,
                    'thread_id' => (int)$targetThreadId,
                    'user_id' => (int)$targetUserId,
                    'created_at' => $now,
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
            $this->writer->deleteByIds('posts', $postIds);

            $threadIds = array_map(fn ($m) => (string)$m->target_id, $this->idMapper->listMappings($context->runUuid, 'threads', 100000));
            $this->writer->deleteByIds('threads', $threadIds);

            $categoryIds = array_map(fn ($m) => (string)$m->target_id, $this->idMapper->listMappings($context->runUuid, 'forums', 100000));
            $this->writer->deleteByIds('categories', $categoryIds);
        }
    }
}
