<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use Manux\Extension\MigrationMyBb\Adapter\MyBbSourceAdapter;
use Manux\Extension\MigrationVBulletin34\Adapter\VBulletin34SourceAdapter;
use Manux\Extension\MigrationVBulletin56\Adapter\VBulletin56SourceAdapter;
use Manux\Extension\MigrationXenForo\Adapter\XenForoSourceAdapter;
use PHPUnit\Framework\TestCase;

final class SourceAdaptersTest extends TestCase
{
    public function testMyBbSourceAdapter(): void
    {
        $adapter = new MyBbSourceAdapter();
        $this->assertSame('mybb', $adapter->getPlatformId());
        $this->assertSame('MyBB 1.8', $adapter->getDisplayName());
        $this->assertContains('users', $adapter->getSupportedEntities());

        $source = $this->createMock(SourceConnectionInterface::class);
        $source->method('getTables')->willReturn(['mybb_users', 'mybb_forums', 'mybb_threads', 'mybb_posts', 'mybb_settings']);
        $source->method('query')->willReturn([['value' => '1824']]);
        $source->method('getRowCount')->willReturn(100);

        $schema = $adapter->detectSchema($source);
        $this->assertTrue($schema->valid);
        $this->assertSame('mybb', $schema->platform);
        $this->assertSame('mybb_', $schema->tablePrefix);

        $inventory = $adapter->analyzeInventory($source);
        $this->assertArrayHasKey('users', $inventory->counts);
    }

    public function testXenForoSourceAdapter(): void
    {
        $adapter = new XenForoSourceAdapter();
        $this->assertSame('xenforo', $adapter->getPlatformId());
        $this->assertSame('XenForo 2.x', $adapter->getDisplayName());

        $source = $this->createMock(SourceConnectionInterface::class);
        $source->method('getTables')->willReturn(['xf_user', 'xf_node', 'xf_thread', 'xf_post', 'xf_option']);
        $source->method('query')->willReturn([['option_value' => '2020270']]);
        $source->method('getRowCount')->willReturn(50);

        $schema = $adapter->detectSchema($source);
        $this->assertTrue($schema->valid);
        $this->assertSame('xenforo', $schema->platform);

        $inventory = $adapter->analyzeInventory($source);
        $this->assertArrayHasKey('threads', $inventory->counts);
    }

    public function testVBulletin34SourceAdapter(): void
    {
        $adapter = new VBulletin34SourceAdapter();
        $this->assertSame('vbulletin34', $adapter->getPlatformId());

        $source = $this->createMock(SourceConnectionInterface::class);
        $source->method('getTables')->willReturn(['user', 'forum', 'thread', 'post', 'setting']);
        $source->method('query')->willReturn([['value' => '4.2.5']]);
        $source->method('getRowCount')->willReturn(25);

        $schema = $adapter->detectSchema($source);
        $this->assertTrue($schema->valid);

        $inventory = $adapter->analyzeInventory($source);
        $this->assertArrayHasKey('posts', $inventory->counts);
    }

    public function testVBulletin56SourceAdapter(): void
    {
        $adapter = new VBulletin56SourceAdapter();
        $this->assertSame('vbulletin56', $adapter->getPlatformId());

        $source = $this->createMock(SourceConnectionInterface::class);
        $source->method('getTables')->willReturn(['user', 'node', 'text', 'setting']);
        $source->method('query')->willReturn([['value' => '5.6.4']]);
        $source->method('getRowCount')->willReturn(10);

        $schema = $adapter->detectSchema($source);
        $this->assertTrue($schema->valid);

        $inventory = $adapter->analyzeInventory($source);
        $this->assertArrayHasKey('users', $inventory->counts);
    }
}
