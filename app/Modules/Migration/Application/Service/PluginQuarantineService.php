<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Service;

use App\Core\Path;
use App\Modules\Migration\Domain\Contract\MigrationArtifactRepositoryInterface;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\DTO\QuarantineSummary;
use App\Modules\Migration\Domain\Model\MigrationArtifact;

final class PluginQuarantineService
{
    private const array SENSITIVE_COLUMNS = [
        'password',
        'salt',
        'token',
        'secret',
        'key',
        'auth',
        'session_id',
        'remember_token',
        'api_key',
        'access_token',
    ];

    public function __construct(
        private readonly ?MigrationArtifactRepositoryInterface $artifactRepo = null,
        private readonly ?string $quarantineDir = null
    ) {
    }

    public function quarantineTables(
        string $runUuid,
        array $tableNames,
        SourceConnectionInterface $source,
        string $sourcePlatform
    ): QuarantineSummary {
        $storageDir = $this->quarantineDir ?? Path::storage('quarantine');
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0775, true);
        }

        $tableSummaries = [];
        $totalRows = 0;
        $exportData = [];

        foreach ($tableNames as $table) {
            $tableName = (string)$table;
            $columns = $source->getTableColumns($tableName);
            $count = $source->getRowCount($tableName);
            $totalRows += $count;

            $sampleRows = $source->getSampleRows($tableName, 5);
            $maskedSamples = array_map([$this, 'maskRow'], $sampleRows);

            $tableSummaries[$tableName] = [
                'table' => $tableName,
                'columns' => $columns,
                'row_count' => $count,
                'samples' => $maskedSamples,
            ];

            $exportData[$tableName] = [
                'columns' => $columns,
                'row_count' => $count,
                'schema' => $tableSummaries[$tableName],
            ];
        }

        $scaffoldCode = $this->generateAdapterScaffold($sourcePlatform, $tableSummaries);
        $exportData['scaffold_template'] = $scaffoldCode;

        $jsonPayload = (string)json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $encryptedPayload = $this->encryptPayload($jsonPayload);

        $fileName = "quarantine_{$runUuid}.dat";
        $filePath = "{$storageDir}/{$fileName}";
        file_put_contents($filePath, $encryptedPayload);

        $fileHash = hash_file('sha256', $filePath) ?: '';
        $fileSize = filesize($filePath) ?: 0;
        $expiresAt = date('Y-m-d H:i:s', time() + (30 * 86400));

        if ($this->artifactRepo !== null) {
            $artifact = new MigrationArtifact();
            $artifact->run_uuid = $runUuid;
            $artifact->artifact_type = 'quarantine_package';
            $artifact->file_path = $filePath;
            $artifact->file_size = $fileSize;
            $artifact->file_hash = $fileHash;
            $artifact->expires_at = $expiresAt;
            $this->artifactRepo->save($artifact);
        }

        return new QuarantineSummary(
            $runUuid,
            $filePath,
            count($tableNames),
            $totalRows,
            $tableSummaries,
            $scaffoldCode,
            $expiresAt
        );
    }

    private function maskRow(array $row): array
    {
        $masked = [];
        foreach ($row as $col => $val) {
            $colLower = strtolower((string)$col);
            $isSensitive = false;
            foreach (self::SENSITIVE_COLUMNS as $needle) {
                if (str_contains($colLower, $needle)) {
                    $isSensitive = true;
                    break;
                }
            }

            $masked[$col] = $isSensitive ? '********' : $val;
        }
        return $masked;
    }

    private function generateAdapterScaffold(string $platform, array $tableSummaries): string
    {
        $className = 'Custom' . ucfirst($platform) . 'PluginMigrationAdapter';
        $tableList = implode("', '", array_keys($tableSummaries));

        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Modules\Migration\Custom;

use App\Modules\Migration\Domain\Contract\MigrationSourceAdapterInterface;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\Contract\StreamReaderInterface;
use App\Modules\Migration\Domain\DTO\InventoryAnalysisResult;
use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;
use App\Modules\Migration\Domain\DTO\SchemaDetectionResult;

final class {$className} implements MigrationSourceAdapterInterface
{
    private const array QUARANTINED_TABLES = ['{$tableList}'];

    public function getPlatformId(): string
    {
        return 'custom_{$platform}';
    }

    public function getDisplayName(): string
    {
        return 'Custom {$platform} Extension Adapter';
    }

    public function getSupportedVersions(): array
    {
        return ['1.0.0'];
    }

    public function detectSchema(SourceConnectionInterface \$source): SchemaDetectionResult
    {
        return new SchemaDetectionResult(true, \$this->getPlatformId(), '1.0.0', \$source->getTablePrefix(), 'utf8mb4', self::QUARANTINED_TABLES);
    }

    public function analyzeInventory(SourceConnectionInterface \$source): InventoryAnalysisResult
    {
        return new InventoryAnalysisResult([], [], self::QUARANTINED_TABLES, 0);
    }

    public function getRuleCatalog(): PluginRuleCatalog
    {
        return new PluginRuleCatalog();
    }

    public function getSupportedEntities(): array
    {
        return ['custom_data'];
    }

    public function createStreamReader(string \$entityType, SourceConnectionInterface \$source, array \$options = []): StreamReaderInterface
    {
        return new \App\Modules\Migration\Infrastructure\Source\MemoryStreamReader(\$entityType, []);
    }
}
PHP;
    }

    private function encryptPayload(string $plaintext): string
    {
        $key = hash('sha256', (string)(getenv('APP_KEY') ?: 'manux-default-quarantine-key-2026'), true);
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $ciphertext);
    }
}
