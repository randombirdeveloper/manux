<?php

declare(strict_types=1);

namespace App\Console\Commands\SqliteImport;

use App\Database\Connection;
use App\Database\DatabaseInspectionService;
use App\Database\Query\QueryBuilder;

final class SqliteImportVerifier
{
    public function verify(
        array $tablesToMigrate,
        array $previewData,
        Connection $sourceConnection,
        Connection $targetConnection,
        DatabaseInspectionService $targetInspection,
        ?callable $onSuccess = null,
        ?callable $onError = null
    ): bool {
        $validationPassed = true;

        foreach ($tablesToMigrate as $table) {
            $sourceCnt = $previewData[$table]['count'];
            $targetCnt = (new QueryBuilder($targetConnection))->table($table)->count();

            if ($sourceCnt !== $targetCnt) {
                if ($onError !== null) {
                    $onError("  [HATA] {$table}: Satır sayısı uyuşmuyor! Kaynak: {$sourceCnt}, Hedef: {$targetCnt}");
                }
                $validationPassed = false;
                continue;
            }

            if ($sourceCnt > 0) {
                $sortCol = in_array('id', array_keys($targetInspection->getTableColumns($table)), true) ? 'id' : null;
                $srcSample = $this->fetchSample($sourceConnection, $table, $sortCol);
                $tgtSample = $this->fetchSample($targetConnection, $table, $sortCol);

                $srcHash = $this->computeChecksum($srcSample);
                $tgtHash = $this->computeChecksum($tgtSample);

                if ($srcHash !== $tgtHash) {
                    if ($onError !== null) {
                        $onError("  [HATA] {$table}: Veri checksum uyuşmazlığı! (Kaynak: {$srcHash}, Hedef: {$tgtHash})");
                    }
                    $validationPassed = false;
                    continue;
                }
            }

            if ($onSuccess !== null) {
                $onSuccess("  [DOĞRULANDI] {$table}: {$targetCnt} kayıt ve checksum eşleşti.");
            }
        }

        return $validationPassed;
    }

    private function fetchSample(Connection $connection, string $table, ?string $sortCol): array
    {
        $query = (new QueryBuilder($connection))->table($table);
        if ($sortCol !== null) {
            $query->orderBy($sortCol, 'ASC');
        }
        return $query->limit(100)->get();
    }

    private function computeChecksum(array $sample): string
    {
        $normalized = array_map(static function (array $row): array {
            ksort($row);
            return array_map(
                static fn($v) => is_numeric($v) && !str_contains((string)$v, '.') ? (string)(int)$v : (string)$v,
                $row
            );
        }, $sample);

        return hash('sha256', (string)json_encode($normalized, JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
