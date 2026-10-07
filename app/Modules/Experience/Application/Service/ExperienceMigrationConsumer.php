<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;
use App\Modules\Migration\Domain\Contract\MigrationFeatureConsumerInterface;
use App\Modules\Migration\Domain\DTO\BatchImportResult;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;
use App\Modules\Migration\Infrastructure\Persistence\DirectDatabaseWriter;

final class ExperienceMigrationConsumer implements MigrationFeatureConsumerInterface
{
    private DirectDatabaseWriterInterface $writer;

    public function __construct(
        ?DirectDatabaseWriterInterface $writer = null
    ) {
        $this->writer = $writer ?? new DirectDatabaseWriter();
    }

    public function getConsumerId(): string
    {
        return 'experience';
    }

    public function getSupportedFeatures(): array
    {
        return ['branding', 'settings'];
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
            $name = (string)($rec['name'] ?? '');
            $val = (string)($rec['value'] ?? '');

            if ($name === '') {
                continue;
            }

            try {
                $mappedKey = match (strtolower($name)) {
                    'bbname', 'bbtitle', 'board_title', 'sitename' => 'site_name',
                    'bburl', 'board_url', 'siteurl' => 'site_url',
                    'homename', 'site_desc' => 'site_description',
                    default => null,
                };

                if ($mappedKey !== null) {
                    $this->writer->insert('system_settings', [
                        'key' => $mappedKey,
                        'value' => $val,
                        'tenant_id' => $context->tenantId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $imported++;
                }
            } catch (\Throwable) {
                $failed++;
            }
        }

        return new BatchImportResult($imported, 0, $failed, []);
    }

    public function rollback(MigrationExecutionContext $context): void
    {
        $this->writer->deleteWhere(
            'system_settings',
            "`tenant_id` = ? AND `key` IN ('site_name', 'site_url', 'site_description')",
            [$context->tenantId]
        );
    }
}
