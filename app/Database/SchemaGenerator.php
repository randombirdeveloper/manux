<?php

declare(strict_types=1);

namespace App\Database;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;
use App\Database\Attributes\SoftDeletable;
use App\Database\Attributes\Version;
use ReflectionClass;

class SchemaGenerator
{
    public static function generateSql(string $entityClass, string $driver = 'sqlite'): string
    {
        $ref = new ReflectionClass($entityClass);
        $entityAttrs = $ref->getAttributes(Entity::class);

        if (empty($entityAttrs)) {
            throw new \InvalidArgumentException("Class {$entityClass} is missing #[Entity] attribute.");
        }

        /** @var Entity $entityAttr */
        $entityAttr = $entityAttrs[0]->newInstance();
        $tableName = !empty($entityAttr->table) ? $entityAttr->table : strtolower($ref->getShortName()) . 's';

        $columnDefs = [];
        $primaryKeys = [];

        foreach ($ref->getProperties() as $prop) {
            $pkAttrs = $prop->getAttributes(PrimaryKey::class);
            $colAttrs = $prop->getAttributes(Column::class);
            $versionAttrs = $prop->getAttributes(Version::class);

            $propName = $prop->getName();

            if (!empty($pkAttrs) || $propName === 'id') {
                if ($driver === 'sqlite') {
                    $columnDefs[] = "{$propName} INTEGER PRIMARY KEY AUTOINCREMENT";
                } else {
                    $columnDefs[] = "{$propName} INT AUTO_INCREMENT PRIMARY KEY";
                }
                $primaryKeys[] = $propName;
                continue;
            }

            $colType = 'string';
            $isNullable = false;
            $dbColName = $propName;

            if (!empty($colAttrs)) {
                /** @var Column $colAttr */
                $colAttr = $colAttrs[0]->newInstance();
                $colType = $colAttr->type;
                $isNullable = $colAttr->nullable;
                if (!empty($colAttr->name)) {
                    $dbColName = $colAttr->name;
                }
            }

            $type = $prop->getType();
            if ($type) {
                if ($type->allowsNull()) {
                    $isNullable = true;
                }
            }

            $sqlType = self::mapToSqlType($colType, $type ? $type->getName() : null, $driver);
            $nullSql = $isNullable ? 'NULL' : 'NOT NULL';

            $columnDefs[] = "{$dbColName} {$sqlType} {$nullSql}";
        }

        // Handle SoftDeletable attribute if not manually added as property
        $softAttrs = $ref->getAttributes(SoftDeletable::class);
        if (!empty($softAttrs)) {
            /** @var SoftDeletable $softAttr */
            $softAttr = $softAttrs[0]->newInstance();
            $softCol = $softAttr->column;
            if (!in_array($softCol, array_map(fn($p) => $p->getName(), $ref->getProperties()), true)) {
                $columnDefs[] = "{$softCol} VARCHAR(19) NULL";
            }
        }

        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (\n  " . implode(",\n  ", $columnDefs) . "\n)";
        if ($driver === 'mysql') {
            $sql .= " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        } else {
            $sql .= ";";
        }

        return $sql;
    }

    public static function syncAll(Connection $connection, string $entitiesDir = __DIR__ . '/../Domain/Entities'): array
    {
        $files = glob($entitiesDir . '/*.php');
        $executedSql = [];
        $pdo = $connection->getPdo();

        $driver = method_exists($pdo, 'getAttribute') ? $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) : 'sqlite';

        foreach ($files as $file) {
            $className = 'App\\Domain\\Entities\\' . basename($file, '.php');
            if (!class_exists($className)) {
                require_once $file;
            }

            if (!class_exists($className)) {
                continue;
            }

            $ref = new ReflectionClass($className);
            if (empty($ref->getAttributes(Entity::class))) {
                continue;
            }

            $sql = self::generateSql($className, $driver);
            $pdo->exec($sql);
            $executedSql[$className] = $sql;
        }

        return $executedSql;
    }

    private static function mapToSqlType(string $colType, ?string $phpType, string $driver): string
    {
        if ($colType === 'boolean' || $phpType === 'bool') {
            return 'TINYINT DEFAULT 0';
        }

        if ($colType === 'integer' || $phpType === 'int') {
            return 'INT DEFAULT 0';
        }

        if ($colType === 'text') {
            return 'TEXT';
        }

        return 'VARCHAR(255)';
    }
}
