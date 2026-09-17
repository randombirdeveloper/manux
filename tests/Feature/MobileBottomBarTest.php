<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class MobileBottomBarTest extends TestCase
{
    private TemplateEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new TemplateEngine();
    }

    public function testMobileBottomBarRendersRequiredNavigationLinks(): void
    {
        ob_start();
        $currentUserId = 0;
        $unreadNotificationsCount = 5;
        \App\Core\FileLoader::include('theme.default.mobile_bottom_bar', get_defined_vars());
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertStringContainsString('data-mobile-bottom-bar', $html);
        self::assertStringContainsString('mobile-bottom-bar-fab', $html);
        self::assertStringContainsString('fa-house', $html);
        self::assertStringContainsString('fa-magnifying-glass', $html);
        self::assertStringContainsString('fa-plus', $html);
        self::assertStringContainsString('fa-bell', $html);
        self::assertStringContainsString('fa-right-to-bracket', $html);
        self::assertStringContainsString('mobile-bottom-bar-badge', $html);
        self::assertStringContainsString('5', $html);
    }

    public function testMobileBottomBarRendersProfileWhenAuthenticated(): void
    {
        ob_start();
        $currentUserId = 42;
        $unreadNotificationsCount = 0;
        \App\Core\FileLoader::include('theme.default.mobile_bottom_bar', get_defined_vars());
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertStringContainsString('fa-user', $html);
        self::assertStringNotContainsString('mobile-bottom-bar-badge', $html);
    }

    public function testMobileBottomBarHighlightsActiveHomeRoute(): void
    {
        ob_start();
        $currentUserId = 0;
        $unreadNotificationsCount = 0;
        $navigation = ['home' => true];
        \App\Core\FileLoader::include('theme.default.mobile_bottom_bar', get_defined_vars());
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertMatchesRegularExpression('/data-nav-target="home"[^>]*aria-current="page"/', $html);
        self::assertStringNotContainsString('data-nav-target="search" class="mobile-bottom-bar-item active"', $html);
    }

    public function testMobileBottomBarHighlightsActiveSearchRoute(): void
    {
        ob_start();
        $currentUserId = 0;
        $unreadNotificationsCount = 0;
        $navigation = ['search' => true];
        \App\Core\FileLoader::include('theme.default.mobile_bottom_bar', get_defined_vars());
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertMatchesRegularExpression('/data-nav-target="search"[^>]*aria-current="page"/', $html);
        self::assertStringNotContainsString('data-nav-target="home" aria-current="page"', $html);
    }

    public function testMobileBottomBarHighlightsActiveCreateRoute(): void
    {
        ob_start();
        $currentUserId = 1;
        $unreadNotificationsCount = 0;
        $navigation = ['create' => true];
        \App\Core\FileLoader::include('theme.default.mobile_bottom_bar', get_defined_vars());
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertMatchesRegularExpression('/data-nav-target="create"[^>]*aria-current="page"/', $html);
    }

    public function testMobileBottomBarHighlightsActiveNotificationsRoute(): void
    {
        ob_start();
        $currentUserId = 1;
        $unreadNotificationsCount = 2;
        $navigation = ['notifications' => true];
        \App\Core\FileLoader::include('theme.default.mobile_bottom_bar', get_defined_vars());
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertMatchesRegularExpression('/data-nav-target="notifications"[^>]*aria-current="page"/', $html);
        self::assertStringContainsString('data-action="open-notifications-drawer"', $html);
    }

    public function testMobileBottomBarThreadRouteHighlightsHomeAndShowsReplyFabWithoutAriaCurrent(): void
    {
        ob_start();
        $currentUserId = 1;
        $unreadNotificationsCount = 0;
        $navigation = ['home' => true, 'thread' => true];
        \App\Core\FileLoader::include('theme.default.mobile_bottom_bar', get_defined_vars());
        $html = ob_get_clean();

        self::assertIsString($html);
        
        self::assertMatchesRegularExpression('/data-nav-target="home"[^>]*aria-current="page"/', $html);
        
        self::assertStringContainsString('data-nav-target="reply"', $html);
        self::assertStringContainsString('data-action="scroll-to-reply"', $html);
        self::assertDoesNotMatchRegularExpression('/data-nav-target="reply"[^>]*aria-current/', $html);
    }

    public function testMobileBottomBarUnmatchedRouteHasNoActiveItem(): void
    {
        ob_start();
        $currentUserId = 0;
        $unreadNotificationsCount = 0;
        $navigation = [];
        \App\Core\FileLoader::include('theme.default.mobile_bottom_bar', get_defined_vars());
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertStringNotContainsString('aria-current="page"', $html);
        self::assertStringNotContainsString('class="mobile-bottom-bar-item active"', $html);
        self::assertStringNotContainsString('class="mobile-bottom-bar-fab active"', $html);
    }

    public function testMobileBottomBarDirectsGuestNotificationsToLogin(): void
    {
        ob_start();
        $currentUserId = 0;
        $unreadNotificationsCount = 0;
        $navigation = ['home' => true];
        \App\Core\FileLoader::include('theme.default.mobile_bottom_bar', get_defined_vars());
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertMatchesRegularExpression('/data-nav-target="notifications"/', $html);
        self::assertStringContainsString(route_path('login.post') . '?return_to=', $html);
        self::assertStringNotContainsString('data-action="open-notifications-drawer"', $html);
    }

    public function testSkeletonThreadListRendersAccessiblePlaceholders(): void
    {
        ob_start();
        \App\Core\FileLoader::include('theme.default.skeleton_thread_list', get_defined_vars());
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertStringContainsString('role="status"', $html);
        self::assertStringContainsString('skeleton-thread-list', $html);
        self::assertStringContainsString('skeleton-avatar', $html);
        self::assertStringContainsString('skeleton-line', $html);
    }
}
