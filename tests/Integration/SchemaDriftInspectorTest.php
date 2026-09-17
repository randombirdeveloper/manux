<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\Schema\Blueprint;
use App\Database\Schema\Schema;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use App\Infrastructure\Persistence\SchemaDriftInspector;
use PHPUnit\Framework\TestCase;

final class SchemaDriftInspectorTest extends TestCase
{
    public function testInspectorReportsMissingTableWithoutChangingSchema(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $metadata = new EntityMetadataRegistry([
            'Tests\\Fixtures\\SampleEntity' => [
                'table' => 'sample_entities',
                'primary_key' => 'id',
                'version' => null,
                'soft_delete' => null,
                'columns' => ['id' => ['name' => 'id']],
            ],
        ]);

        $inspector = new SchemaDriftInspector($connection, $metadata);
        self::assertSame(
            [['kind' => 'missing_table', 'table' => 'sample_entities', 'column' => null]],
            $inspector->inspect()
        );

        $tables = $connection->getPdo()->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll();
        self::assertSame([], $tables);
    }

    public function testInspectorReportsMissingColumnsAndAcceptsMatchingSchema(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $schema = new Schema($connection->getPdo());
        $schema->create('sample_entities', function (Blueprint $table): void {
            $table->id();
        });

        $metadata = new EntityMetadataRegistry([
            'Tests\\Fixtures\\SampleEntity' => [
                'table' => 'sample_entities',
                'primary_key' => 'id',
                'version' => null,
                'soft_delete' => null,
                'columns' => [
                    'id' => ['name' => 'id'],
                    'name' => ['name' => 'name'],
                ],
            ],
        ]);

        $inspector = new SchemaDriftInspector($connection, $metadata);
        self::assertSame(
            [['kind' => 'missing_column', 'table' => 'sample_entities', 'column' => 'name']],
            $inspector->inspect()
        );

        $schema->table('sample_entities', function (Blueprint $table): void {
            $table->string('name', 255)->default('');
        });
        self::assertSame([], $inspector->inspect());
    }
}
