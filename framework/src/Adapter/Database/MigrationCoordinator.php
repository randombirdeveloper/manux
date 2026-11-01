<?php

declare(strict_types=1);

namespace Framework\Adapter\Database;

use PDO;

final class MigrationCoordinator
{
    private const TABLE_NAME = 'extension_migrations';
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    public function ensureTableExists(PDO $pdo): void
    {
        $pdo->exec(PdoDriverDialect::compileCreateExtensionMigrationsTableSql($pdo, self::TABLE_NAME));
    }

    public function getExecutedMigrations(PDO $pdo): array
    {
        $this->ensureTableExists($pdo);
        $stmt = $pdo->query('SELECT migration_class FROM ' . self::TABLE_NAME);
        return $stmt ? ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];
    }

    public function migrate(PDO $pdo, array $migrationsByExtension): array
    {
        $this->ensureTableExists($pdo);
        $executed = $this->getExecutedMigrations($pdo);
        $executedMap = array_flip($executed);
        $applied = [];

        foreach ($migrationsByExtension as $extensionId => $migrationClasses) {
            foreach ($migrationClasses as $migrationClass) {
                if (isset($executedMap[$migrationClass])) {
                    continue;
                }

                if (!class_exists($migrationClass)) {
                    continue;
                }

                $migration = new $migrationClass();
                if (method_exists($migration, 'up')) {
                    $migration->up($pdo);
                }

                $stmt = $pdo->prepare('INSERT INTO ' . self::TABLE_NAME . ' (extension_id, migration_class, executed_at) VALUES (:ext, :class, :now)');
                $stmt->execute([
                    ':ext' => (string)$extensionId,
                    ':class' => $migrationClass,
                    ':now' => date(self::DATE_FORMAT),
                ]);

                $applied[] = $migrationClass;
                $executedMap[$migrationClass] = true;
            }
        }

        return $applied;
    }
}
