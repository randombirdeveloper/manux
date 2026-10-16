<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

final class AdminNavigationContractTest extends TestCase
{
    public function testNavigationSidebarAdminLinkContainsStaticFullNavigationAttributes(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/navigation-sidebar.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('hx-boost="false"', $content);
        self::assertStringContainsString('data-full-navigation="true"', $content);
        self::assertStringContainsString('theme.sidebar_nav.admin_cp', $content);
    }

    public function testHeaderNavUserDropdownAdminLinkContainsStaticFullNavigationAttributes(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/header-nav.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('hx-boost="false"', $content);
        self::assertStringContainsString('data-full-navigation="true"', $content);
        self::assertStringContainsString('theme.header.admin_cp', $content);
    }

    public function testHeaderCompactUserDropdownAdminLinkContainsStaticFullNavigationAttributes(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/header-compact.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('hx-boost="false"', $content);
        self::assertStringContainsString('data-full-navigation="true"', $content);
        self::assertStringContainsString('theme.header.admin_cp', $content);
    }

    public function testHeaderMobileMenuAdminLinkContainsStaticFullNavigationAttributes(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/header-mobile-menu.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('hx-boost="false"', $content);
        self::assertStringContainsString('data-full-navigation="true"', $content);
        self::assertStringContainsString('theme.header.admin_cp', $content);
    }

    public function testMainLayoutAdminPreviewLinksContainStaticFullNavigationAttributes(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/layouts/main.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('hx-boost="false"', $content);
        self::assertStringContainsString('data-full-navigation="true"', $content);
        self::assertStringContainsString('route(\'admin.themes.layout\')', $content);
    }
}
