<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Domain\Entities\Role;
use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;
use App\Modules\Migration\Domain\Contract\MigrationFeatureConsumerInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\DTO\BatchImportResult;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;
use App\Modules\Migration\Infrastructure\Persistence\DirectDatabaseWriter;

final class IdentityMigrationConsumer implements MigrationFeatureConsumerInterface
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
        return 'identity_access';
    }

    public function getSupportedFeatures(): array
    {
        return ['users'];
    }

    public function validatePreconditions(MigrationExecutionContext $context): array
    {
        return [];
    }

    public function importBatch(string $feature, array $records, MigrationExecutionContext $context): BatchImportResult
    {
        if ($feature !== 'users' || empty($records)) {
            return BatchImportResult::success(0);
        }

        $imported = 0;
        $failed = 0;
        $issues = [];
        $mappings = [];
        $now = date('Y-m-d H:i:s');

        foreach ($records as $record) {
            $sourceId = (string)($record['source_id'] ?? '');
            $username = trim((string)($record['username'] ?? ''));
            $email = trim((string)($record['email'] ?? ''));

            if ($username === '' || $email === '') {
                $failed++;
                $issues[] = [
                    'severity' => 'warning',
                    'code' => 'INVALID_USER_DATA',
                    'message' => "User record {$sourceId} has empty username or email",
                    'source_id' => $sourceId,
                ];
                continue;
            }

            try {
                $userData = [
                    'tenant_id' => $context->tenantId,
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
                    'role' => (int)($record['usergroup'] ?? 2) === 4 ? Role::ROLE_ADMIN : Role::ROLE_MEMBER,
                    'status' => 'active',
                    'reputation' => (int)($record['reputation'] ?? 0),
                    'created_at' => isset($record['regdate']) ? date('Y-m-d H:i:s', (int)$record['regdate']) : $now,
                    'updated_at' => $now,
                ];

                $targetId = (string)$this->writer->insert('users', $userData);

                if (!empty($record['password_hash'])) {
                    $legacyData = [
                        'user_id' => (int)$targetId,
                        'source_platform' => $context->sourcePlatform,
                        'legacy_hash' => (string)$record['password_hash'],
                        'legacy_salt' => (string)($record['salt'] ?? ''),
                        'legacy_scheme' => (string)($record['password_scheme'] ?? $context->sourcePlatform),
                        'created_at' => $now,
                    ];
                    $this->writer->insert('legacy_user_passwords', $legacyData);
                }

                $mappings[] = [
                    'source_id' => $sourceId,
                    'target_id' => $targetId,
                    'metadata' => ['username' => $username, 'email' => $email],
                ];
                $imported++;
            } catch (\Throwable $e) {
                $failed++;
                $issues[] = [
                    'severity' => 'error',
                    'code' => 'USER_INSERT_ERROR',
                    'message' => $e->getMessage(),
                    'source_id' => $sourceId,
                ];
            }
        }

        if ($this->idMapper !== null && !empty($mappings)) {
            $this->idMapper->recordBatch($context->runUuid, $context->tenantId, 'users', $mappings);
        }

        return new BatchImportResult($imported, 0, $failed, $issues);
    }

    public function rollback(MigrationExecutionContext $context): void
    {
        if ($this->idMapper !== null) {
            $mappings = $this->idMapper->listMappings($context->runUuid, 'users', 100000);
            $userIds = array_map(fn ($m) => (string)$m->target_id, $mappings);
            $nonAdminIds = array_filter($userIds, fn ($id) => is_numeric($id) && (int)$id > 1);

            $this->writer->deleteByIds('legacy_user_passwords', $nonAdminIds, 'user_id');
            $this->writer->deleteByIds('users', $nonAdminIds);
        }
    }
}
