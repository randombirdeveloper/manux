<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Domain\Entities\FailedJob;
use App\Domain\Entities\Report;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Infrastructure\Persistence\EntityReportRepository;
use App\View\PageBuilder\LayoutManager;
use App\View\ThemeCustomizer;
use PHPUnit\Framework\TestCase;

final class SQLiteRepositoryContractTest extends TestCase
{
    public function testUserRepositoryPersistsAndFindsCanonicalUser(): void
    {
        $repository = new EntityManagerUserRepository(new EntityManager(new Connection()));
        $user = new User();
        $user->username = 'sqlite-contract-user';
        $user->email = 'sqlite-contract@example.test';
        $user->password_hash = password_hash('sqlite-contract-password', PASSWORD_ARGON2ID);
        $repository->save($user);

        self::assertNotNull($user->id);
        self::assertSame($user->id, $repository->findByEmail($user->email)?->id);
        self::assertSame($user->id, $repository->findByUsername($user->username)?->id);
    }

    public function testBoundedContextRepositoryContracts(): void
    {
        $connection = new Connection();
        $store = new EntityManager($connection);
        $layouts = new LayoutManager(new \App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository($connection));
        $layoutId = $layouts->saveLayout('Contract Layout', 'contract-layout', ['sections' => []]);
        self::assertGreaterThan(0, $layoutId);
        self::assertSame([], $layouts->getLayoutBySlug('contract-layout')['layout_data']['sections']);
        self::assertNotEmpty($layouts->getRevisions($layoutId));

        $themes = new ThemeCustomizer(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($connection));
        self::assertTrue($themes->saveCustomization('default', 'colors', 'primary', '#123456'));
        self::assertSame('#123456', $themes->getCustomizations('default')['colors']['primary']);

        $reports = new EntityReportRepository($store);
        $report = new Report();
        $report->reporter_id = 1;
        $report->target_type = 'thread';
        $report->target_id = 1;
        $report->reason = 'contract';
        $report->setStatus(\App\Domain\Enums\ReportStatus::PENDING);
        $reports->save($report);
        self::assertSame($report->id, $reports->findById((int)$report->id)?->id);
        self::assertNotEmpty($reports->findPending());

        $failedJobs = new EntityFailedJobRepository($store);
        $failedJob = new FailedJob();
        $failedJob->queue = 'contract';
        $failedJob->payload = 'payload';
        $failedJob->exception = 'exception';
        $failedJobs->save($failedJob);
        self::assertSame(1, $failedJobs->count());
        self::assertSame($failedJob->id, $failedJobs->findById((int)$failedJob->id)?->id);
        self::assertSame(1, $failedJobs->purge());
    }
}
