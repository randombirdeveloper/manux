<?php

declare(strict_types=1);

namespace Tests\Integration\Seo;

use PDO;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\SeoTestSeeder;

#[Group('seo')]
final class SeoTestSeederTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function testSeedAllCreatesDataAcrossTenants(): void
    {
        $seeder = new SeoTestSeeder($this->pdo);
        $seeder->seedAll();

        $tenantCount = (int)$this->pdo->query('SELECT COUNT(*) FROM tenants')->fetchColumn();
        $this->assertSame(2, $tenantCount);

        $catCount = (int)$this->pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
        $this->assertSame(5, $catCount);

        $threadCount = (int)$this->pdo->query('SELECT COUNT(*) FROM threads')->fetchColumn();
        $this->assertSame(3, $threadCount);
    }
}
