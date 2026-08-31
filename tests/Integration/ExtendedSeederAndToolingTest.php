<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Console\Commands\CompileThemeCssCommand;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Badge;
use App\Domain\Entities\Tag;
use Database\Seeders\DatabaseSeeder;

class ExtendedSeederAndToolingTest extends TestCase
{
    public function testDatabaseSeederRunsAndPopulatesTagsAndBadges(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $seeder = new DatabaseSeeder();
        $seeder->run($em);

        $tags = $em->findAll(Tag::class);
        $this->assertTrue(count($tags) >= 1, 'Seeder should populate tags');

        $badges = $em->findAll(Badge::class);
        $this->assertTrue(count($badges) >= 1, 'Seeder should populate badges');
    }

    public function testMakefileExists(): void
    {
        $makefilePath = __DIR__ . '/../../Makefile';
        $this->assertTrue(file_exists($makefilePath), 'Makefile must exist');
    }

    public function testCompileThemeCssCommand(): void
    {
        $cmd = new CompileThemeCssCommand();
        ob_start();
        $exitCode = $cmd->handle('default');
        $output = ob_get_clean();

        $this->assertTrue($exitCode === 0);
        $this->assertTrue(!empty($output));
    }
}
