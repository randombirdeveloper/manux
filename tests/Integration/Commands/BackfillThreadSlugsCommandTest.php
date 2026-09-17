<?php

declare(strict_types=1);

namespace Tests\Integration\Commands;

use App\Console\Commands\BackfillThreadSlugsCommand;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Services\ThreadSlugService;
use PHPUnit\Framework\TestCase;

final class BackfillThreadSlugsCommandTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->em = new EntityManager($this->connection);

        $cat = new Category();
        $cat->name = 'Genel';
        $cat->slug = 'genel';
        $this->em->save($cat);
    }

    public function testDryRunDoesNotModifyDatabase(): void
    {
        $t1 = new Thread([
            'category_id' => 1,
            'user_id' => 1,
            'title' => 'Eski Konu Bir',
            'slug' => 'eski-konu-bir',
            'content' => 'Icerik 1',
        ]);
        $this->em->save($t1);

        $command = new BackfillThreadSlugsCommand($this->connection);

        ob_start();
        $exitCode = $command->execute(['--dry-run']);
        $output = ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('[DRY RUN]', $output);

        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT slug FROM threads WHERE id = :id');
        $stmt->execute([':id' => $t1->id]);
        $currentSlug = $stmt->fetchColumn();

        self::assertSame('eski-konu-bir', $currentSlug);
    }

    public function testBackfillUpdatesSlugsAndRollbackRestoresThem(): void
    {
        $t1 = new Thread([
            'category_id' => 1,
            'user_id' => 1,
            'title' => 'PHP Kurulum Rehberi',
            'slug' => 'eski-rehber-slug',
            'content' => 'Icerik 1',
        ]);
        $this->em->save($t1);
        $id1 = (int)$t1->id;

        $t2 = new Thread([
            'category_id' => 1,
            'user_id' => 1,
            'title' => 'MySQL Optimizasyonu',
            'slug' => 'mysql-eski',
            'content' => 'Icerik 2',
        ]);
        $this->em->save($t2);
        $id2 = (int)$t2->id;

        $command = new BackfillThreadSlugsCommand($this->connection);

        ob_start();
        $exitCode = $command->execute(['--chunk=1']);
        $output = ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Total updated : 2', $output);

        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT id, slug FROM threads ORDER BY id ASC');
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        self::assertSame("php-kurulum-rehberi-{$id1}", $rows[0]['slug']);
        self::assertSame("mysql-optimizasyonu-{$id2}", $rows[1]['slug']);

        ob_start();
        $resumeExit = $command->execute(['--resume']);
        $resumeOutput = ob_get_clean();

        self::assertSame(0, $resumeExit);
        self::assertStringContainsString('Total updated : 0', $resumeOutput);
        self::assertStringContainsString('Total skipped : 2', $resumeOutput);

        preg_match('/Rollback log\s*:\s*(.+)/', $output, $matches);
        self::assertNotEmpty($matches[1], 'Rollback log path should be in output');
        $logPath = trim($matches[1]);
        self::assertFileExists($logPath);

        ob_start();
        $rollbackExit = $command->execute(["--rollback={$logPath}"]);
        $rollbackOutput = ob_get_clean();

        self::assertSame(0, $rollbackExit);
        self::assertStringContainsString('Successfully restored 2 thread slugs', $rollbackOutput);

        $stmt->execute();
        $restoredRows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        self::assertSame('eski-rehber-slug', $restoredRows[0]['slug']);
        self::assertSame('mysql-eski', $restoredRows[1]['slug']);

        @unlink($logPath);
    }
}
