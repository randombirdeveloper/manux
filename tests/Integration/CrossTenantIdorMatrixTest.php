<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\MigrationRunner;
use App\View\PageBuilder\LayoutManager;
use App\View\ThemeCustomizer;
use PHPUnit\Framework\TestCase;

final class CrossTenantIdorMatrixTest extends TestCase
{
    public function testLayoutsAreIsolatedByTenantAcrossReadListUpdateAndDelete(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();
        $manager = new LayoutManager(new \App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository($connection));
        $manager->saveLayout('Tenant A Home', 'home', ['owner' => 'tenant-a'], '', 'tenant-a', 1);
        $manager->saveLayout('Tenant B Home', 'home', ['owner' => 'tenant-b'], '', 'tenant-b', 2);

        self::assertSame('tenant-a', $manager->getLayoutBySlug('home', 'tenant-a')['layout_data']['owner']);
        self::assertSame('tenant-b', $manager->getLayoutBySlug('home', 'tenant-b')['layout_data']['owner']);
        self::assertCount(1, $manager->getAllLayouts('tenant-a'));
        self::assertCount(1, $manager->getAllLayouts('tenant-b'));

        $manager->deleteLayout('home', 'tenant-a');

        self::assertNull($manager->getLayoutBySlug('home', 'tenant-a'));
        self::assertNotNull($manager->getLayoutBySlug('home', 'tenant-b'));
    }

    public function testThemeCustomizationsAreIsolatedByTenantAcrossReadUpdateAndReset(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();
        $customizer = new ThemeCustomizer(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($connection));
        $customizer->saveCustomization('default', 'colors', 'primary', '#111111', 'tenant-a');
        $customizer->saveCustomization('default', 'colors', 'primary', '#222222', 'tenant-b');

        self::assertSame('#111111', $customizer->getCustomizations('default', 'tenant-a')['colors']['primary']);
        self::assertSame('#222222', $customizer->getCustomizations('default', 'tenant-b')['colors']['primary']);

        $customizer->resetCustomizations('default', 'tenant-a');

        self::assertSame([], $customizer->getCustomizations('default', 'tenant-a'));
        self::assertSame('#222222', $customizer->getCustomizations('default', 'tenant-b')['colors']['primary']);
    }
}
