<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Console\Commands\SqliteImport\SqliteImportVerifier;
use App\Console\Commands\SqliteImport\SqliteTableMigrator;
use App\Core\Config;
use App\Database\Connection;
use App\Database\DatabaseInspectionService;
use App\Database\Query\QueryBuilder;
use App\Domain\Enums\DatabaseDriver;
use App\I18n\Translator;
use Throwable;

final class DbImportSqliteCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Connection $targetConnection = null,
        private readonly Translator $translator = new Translator(),
        private mixed $errorStream = null
    ) {
    }

    public function getTranslator(): Translator
    {
        return $this->translator;
    }

    public function getName(): string
    {
        return 'db:import-sqlite';
    }

    public function getDescription(): string
    {
        return 'Import data from a SQLite database into a target MariaDB or MySQL database.';
    }

    public function execute(array $args = []): int
    {
        $sourcePath = null;
        $targetDriver = null;
        $isExecute = false;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--source=')) {
                $sourcePath = substr($arg, 9);
            } elseif (str_starts_with($arg, '--target=')) {
                $targetDriver = strtolower(substr($arg, 9));
            } elseif ($arg === '--execute') {
                $isExecute = true;
            }
        }

        if (empty($sourcePath)) {
            $this->printError('[HATA] --source parametresi zorunludur. (Örn: --source=/path/to/database.sqlite)');
            return 1;
        }

        if (!is_file($sourcePath) || !is_readable($sourcePath)) {
            $this->printError('[HATA] Kaynak SQLite dosyası bulunamadı veya okunamıyor: ' . $sourcePath);
            return 1;
        }

        if ($targetDriver === null) {
            $targetDriver = strtolower((string)Config::get('database.default', DatabaseDriver::MARIADB->value));
        }

        $targetDriverEnum = DatabaseDriver::tryFromValue($targetDriver);
        if ($targetDriverEnum === null || !$targetDriverEnum->isMariaDbFamily()) {
            $this->printError("[HATA] Hedef sürücü 'mariadb' veya 'mysql' olmalıdır. Verilen: " . $targetDriver);
            return 1;
        }

        try {
            $this->printLine('===============================================================================');
            $this->printLine('                 SQLITE VERİ AKTARIM ARACI (db:import-sqlite)                  ');
            $this->printLine('===============================================================================');
            $modeText = $isExecute ? 'YAZMA (EXECUTE)' : 'YALNIZ İNCELEME (DRY-RUN)';
            $this->printLine('Mod: ' . $modeText);
            $this->printLine('Kaynak (Salt Okunur): ' . $sourcePath);
            $this->printLine('Hedef Sürücü: ' . $targetDriver . "\n");

            $sourceConnection = new Connection([
                'driver' => DatabaseDriver::SQLITE->value,
                'database' => $sourcePath,
            ]);
            $sourceInspection = new DatabaseInspectionService($sourceConnection);

            $targetConn = $this->targetConnection ?? new Connection(
                Config::get("database.connections.{$targetDriver}", [
                    'driver' => $targetDriver,
                    'host' => Config::get('database.connections.mariadb.host', '127.0.0.1'),
                    'port' => Config::get('database.connections.mariadb.port', 3306),
                    'database' => Config::get('database.connections.mariadb.database', 'manux'),
                    'username' => Config::get('database.connections.mariadb.username', 'forum_user'),
                    'password' => Config::get('database.connections.mariadb.password', ''),
                ])
            );
            $targetInspection = new DatabaseInspectionService($targetConn);

            $targetTables = $targetInspection->getTableNames();
            if (!in_array('migrations', $targetTables, true)) {
                $this->printError("[HATA] Hedef veritabanında migration şeması bulunamadı. Lütfen önce 'php bin/console db:migrate' çalıştırınız.");
                return 1;
            }

            $checkTables = ['users', 'threads', 'posts', 'categories'];
            $targetHasData = false;
            $fullTable = null;
            $fullCount = 0;
            foreach ($checkTables as $chkTable) {
                if (in_array($chkTable, $targetTables, true)) {
                    $cnt = (new QueryBuilder($targetConn))->table($chkTable)->count();
                    if ($cnt > 0) {
                        $targetHasData = true;
                        $fullTable = $chkTable;
                        $fullCount = $cnt;
                        break;
                    }
                }
            }

            if ($targetHasData) {
                if ($isExecute) {
                    $this->printError("[HATA] Hedef veritabanı dolu! '{$fullTable}' tablosunda {$fullCount} kayıt tespit edildi.");
                    $this->printError('       Güvenlik nedeniyle dolu hedefe aktarım desteklenmez. Lütfen boş bir hedef veritabanı kullanınız.');
                    return 1;
                }
                $this->printLine("[UYARI] Hedef veritabanı dolu ('{$fullTable}' tablosunda {$fullCount} kayıt). Aktarım için boş hedef gereklidir.\n");
            }

            $sourceTables = $sourceInspection->getTableNames();
            $tablesToMigrate = [];

            foreach (SqliteTableMigrator::DEPENDENCY_ORDER as $t) {
                if (in_array($t, $sourceTables, true) && in_array($t, $targetTables, true)) {
                    $tablesToMigrate[] = $t;
                }
            }

            foreach ($sourceTables as $t) {
                if ($t === 'migrations') {
                    continue;
                }
                if (in_array($t, $targetTables, true) && !in_array($t, $tablesToMigrate, true)) {
                    $tablesToMigrate[] = $t;
                }
            }

            $this->printLine('Aktarılacak Tablo Sayısı: ' . count($tablesToMigrate) . "\n");

            $sourceBuilder = new QueryBuilder($sourceConnection);
            $previewData = [];
            $totalSourceRows = 0;

            foreach ($tablesToMigrate as $table) {
                $sourceCount = $sourceBuilder->table($table)->count();
                $sourceCols = array_keys($sourceInspection->getTableColumns($table));
                $targetCols = array_keys($targetInspection->getTableColumns($table));

                $missingInTarget = array_diff($sourceCols, $targetCols);

                $previewData[$table] = [
                    'count' => $sourceCount,
                    'source_cols' => count($sourceCols),
                    'target_cols' => count($targetCols),
                    'missing_in_target' => $missingInTarget,
                ];
                $totalSourceRows += $sourceCount;
            }

            $this->printLine(sprintf('%-30s | %-12s | %-15s | %-15s', 'Tablo Adı', 'Kayıt Sayısı', 'Kaynak Sütun', 'Hedef Sütun'));
            $this->printLine(str_repeat('-', 80));
            foreach ($previewData as $table => $info) {
                $this->printLine(sprintf(
                    '%-30s | %-12d | %-15d | %-15d',
                    $table,
                    $info['count'],
                    $info['source_cols'],
                    $info['target_cols']
                ));
            }
            $this->printLine(str_repeat('-', 80));
            $this->printLine("Toplam Aktarılacak Kayıt Sayısı: {$totalSourceRows}\n");

            if (!$isExecute) {
                $this->printLine('BİLGİ: İnceleme başarıyla tamamlandı. Hedefte hiçbir değişiklik yapılmadı.');
                $this->printLine("       Verileri aktarmak için komutu '--execute' bayrağıyla tekrar çalıştırınız:");
                $this->printLine("       php bin/console db:import-sqlite --source={$sourcePath} --target={$targetDriver} --execute");
                $this->printLine('===============================================================================');
                return 0;
            }

            $this->printLine('Aktarım başlatılıyor...');
            $targetInspection->setForeignKeyChecks(false);

            $migrator = new SqliteTableMigrator();
            $migratedCounts = $migrator->migrate(
                $tablesToMigrate,
                $previewData,
                $sourceConnection,
                $targetConn,
                $targetInspection,
                500,
                fn (string $table, int $imported, int $total) => $this->printLine("  [AKTARILDI] {$table}: {$imported} / {$total} kayıt aktarıldı.")
            );

            $targetInspection->setForeignKeyChecks(true);

            $this->printLine("\nVeri Bütünlüğü Doğrulaması yapılıyor...");
            $verifier = new SqliteImportVerifier();
            $validationPassed = $verifier->verify(
                $tablesToMigrate,
                $previewData,
                $sourceConnection,
                $targetConn,
                $targetInspection,
                fn (string $msg) => $this->printLine($msg),
                fn (string $msg) => $this->printError($msg)
            );

            if (!$validationPassed) {
                $this->printError("\n[BAŞARISIZ] Veri aktarım doğrulaması başarısız oldu.");
                return 1;
            }

            $this->printLine("\n===============================================================================");
            $this->printLine("TEBRİKLER: SQLite veritabanı başarıyla {$targetDriver} hedefine aktarıldı ve doğrulandı!");
            $this->printLine('Toplam Aktarılan Tablo: ' . count($tablesToMigrate));
            $this->printLine('Toplam Aktarılan Kayıt: ' . array_sum($migratedCounts));
            $this->printLine('===============================================================================');

            return 0;
        } catch (Throwable $e) {
            $this->printError('[KRİTİK HATA] SQLite aktarımı kesildi: ' . $e->getMessage());
            return 1;
        }
    }

    public function setErrorStream(mixed $stream): self
    {
        $this->errorStream = $stream;
        return $this;
    }

    private function printLine(string $message): void
    {
        echo $message . PHP_EOL;
    }

    private function printError(string $message): void
    {
        if (is_resource($this->errorStream)) {
            fwrite($this->errorStream, $message . PHP_EOL);
            return;
        }

        if (defined('STDERR') && is_resource(STDERR)) {
            fwrite(STDERR, $message . PHP_EOL);
            return;
        }

        echo $message . PHP_EOL;
    }
}
