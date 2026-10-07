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
                $columns = array_keys($targetInspection->getTableColumns($table));
                $sortCol = in_array('id', $columns, true) ? 'id' : (isset($columns[0]) ? (string)$columns[0] : null);
                $srcSample = $this->fetchSample($sourceConnection, $table, $sortCol);
                $tgtSample = $this->fetchSample($targetConnection, $table, $sortCol);

                $commonCols = (!empty($srcSample) && !empty($tgtSample))
                    ? array_values(array_intersect(array_keys($srcSample[0]), array_keys($tgtSample[0])))
                    : null;

                $srcHash = $this->computeChecksum($srcSample, $commonCols);
                $tgtHash = $this->computeChecksum($tgtSample, $commonCols);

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

    private function computeChecksum(array $sample, ?array $commonCols = null): string
    {
        $normalized = array_map(static function (array $row) use ($commonCols): array {
            if ($commonCols !== null) {
                $row = array_intersect_key($row, array_flip($commonCols));
            }
            ksort($row);
            return array_map(
                static fn ($v) => is_numeric($v) ? (string)(float)$v : (string)$v,
                $row
            );
        }, $sample);

        usort($normalized, static function (array $a, array $b): int {
            return strcmp((string)json_encode($a), (string)json_encode($b));
        });

        return hash('sha256', (string)json_encode($normalized, JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
