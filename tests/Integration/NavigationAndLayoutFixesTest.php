<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

final class NavigationAndLayoutFixesTest extends TestCase
{
    public function testOverviewTopicRowEnablesTurboBoost(): void
    {
        $filePath = dirname(__DIR__, 2) . '/app/Plugins/ForumOverviewPlugin/Resources/views/partials/topic_row.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringNotContainsString('hx-boost="false"', $content);
        self::assertStringContainsString('<a href="{{ sanitize(threadUrl) }}">', $content);
        self::assertStringContainsString('class="overview-item__category">', $content);
    }

    public function testOverviewReplyRowEnablesTurboBoost(): void
    {
        $filePath = dirname(__DIR__, 2) . '/app/Plugins/ForumOverviewPlugin/Resources/views/partials/reply_row.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringNotContainsString('hx-boost="false"', $content);
        self::assertStringContainsString('<a href="{{ sanitize(postUrl) }}">', $content);
        self::assertStringContainsString('class="overview-item__category">', $content);
    }

    public function testOverviewShellEnablesTurboBoostAndIsolatesPoller(): void
    {
        $filePath = dirname(__DIR__, 2) . '/app/Plugins/ForumOverviewPlugin/Resources/views/public/shell.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('class="overview-poller hidden"', $content);
        self::assertStringNotContainsString('overview-new-topic-btn" hx-boost="false"', $content);
        self::assertStringContainsString('overview-new-topic-btn"', $content);
    }

    public function testHeaderNavUserDropdownEnablesTurboBoost(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/header-nav.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('<div class="dropdown-menu dropdown-menu--right w-52" aria-labelledby="user-menu-button">', $content);
        self::assertStringNotContainsString('class="dropdown-item" hx-boost="false"', $content);
        self::assertStringContainsString('class="dropdown-item"', $content);
    }

    public function testHeaderCompactUserDropdownEnablesTurboBoost(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/header-compact.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('<div class="dropdown-menu dropdown-menu--right w-52" aria-labelledby="user-menu-button">', $content);
        self::assertStringNotContainsString('class="dropdown-item" hx-boost="false"', $content);
        self::assertStringContainsString('class="dropdown-item"', $content);
    }

    public function testHeaderMobileMenuUserSectionEnablesTurboBoost(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/header-mobile-menu.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringNotContainsString('<div hx-boost="false">', $content);
        self::assertStringNotContainsString('class="mobile-nav-link" hx-boost="false"', $content);
        self::assertStringContainsString('class="mobile-nav-link"', $content);
    }

    public function testLayoutSidebarStatisticsContainerOverrides(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/assets/css/layout-sidebar.css';
        self::assertFileExists($filePath);

        $content = $this->loadCssContent($filePath);
        self::assertStringContainsString('.layout-sidebar__info-widgets .site-statistics-section', $content);
        self::assertStringContainsString('.layout-sidebar__info-widgets .site-statistics-section .site-container', $content);
        self::assertStringContainsString('max-width: 100% !important;', $content);
    }

    public function testForumCssAndCommunityCssStatisticsGridConsistency(): void
    {
        $forumCssPath = dirname(__DIR__, 2) . '/themes/default/assets/css/forum.css';
        $communityCssPath = dirname(__DIR__, 2) . '/themes/default/assets/css/community.css';

        self::assertFileExists($forumCssPath);
        self::assertFileExists($communityCssPath);

        $forumCss = $this->loadCssContent($forumCssPath);
        $communityCss = $this->loadCssContent($communityCssPath);

        self::assertStringContainsString('display: grid;', $forumCss);
        self::assertStringContainsString('display: grid;', $communityCss);
        self::assertStringContainsString('grid-template-columns: repeat(2, minmax(0, 1fr));', $forumCss);
        self::assertStringContainsString('grid-template-columns: repeat(2, minmax(0, 1fr));', $communityCss);
        self::assertStringContainsString('grid-template-columns: repeat(4, minmax(0, 1fr));', $forumCss);
        self::assertStringContainsString('grid-template-columns: repeat(4, minmax(0, 1fr));', $communityCss);
        self::assertStringContainsString('.site-shell:has(.thread-header-card) .site-statistics-section .site-container', $forumCss);
    }

    private function loadCssContent(string $path): string
    {
        if (!file_exists($path)) {
            return '';
        }
        $content = (string)file_get_contents($path);
        $dir = dirname($path);
        if (preg_match_all('/@import\s+(?:url\()?[\'"]?([^\'")]+)[\'"]?\)?\s*;/i', $content, $matches)) {
            foreach ($matches[1] as $import) {
                $resolved = $dir . '/' . $import;
                if (file_exists($resolved)) {
                    $content .= "\n" . $this->loadCssContent($resolved);
                }
            }
        }
        return $content;
    }

    public function testThreadShowPlacesStatsInFullWidthContainer(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/threads/show.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('<div class="site-container pb-6 mx-auto w-full">', $content);
        self::assertStringContainsString('thread-detail__stats', $content);
    }

    public function testCategoryListComponentIncludesDataHrefAndEnablesTurboBoost(): void
    {
        $filePath = dirname(__DIR__, 2) . '/app/View/Components/Forum/CategoryListComponent.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString("data-href='{\$catUrl}'", $content);
        self::assertStringNotContainsString("hx-boost='false'", $content);
        self::assertStringContainsString("class='category-card__title-link'", $content);
        self::assertStringContainsString("class='subcategory-pill'", $content);
    }

    public function testNavigationSidebarEnablesTurboBoostOnCategories(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/navigation-sidebar.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringNotContainsString('class="sidebar-nav__badge-pill" hx-boost="false"', $content);
        self::assertStringNotContainsString('hx-boost="false" class="sidebar-nav__badge-pill"', $content);
        self::assertStringContainsString('class="sidebar-nav__badge-pill"', $content);
    }

    public function testSidebarAndMobileMenusExposeCompleteNavigationActions(): void
    {
        $providerPath = dirname(__DIR__, 2) . '/app/Application/Services/ForumNavigationProvider.php';
        $sidebarPath = dirname(__DIR__, 2) . '/themes/default/partials/navigation-sidebar.twig';
        $mobileMenuPath = dirname(__DIR__, 2) . '/themes/default/partials/header-mobile-menu.twig';

        $providerContent = (string)file_get_contents($providerPath);
        $sidebarContent = (string)file_get_contents($sidebarPath);
        $mobileMenuContent = (string)file_get_contents($mobileMenuPath);

        self::assertStringContainsString("'key' => 'leaderboard'", $providerContent);
        self::assertStringContainsString("safeRoute('leaderboard.index'", $providerContent);
        self::assertStringContainsString('data-sidebar-customizer-trigger', $sidebarContent);
        self::assertStringContainsString('data-theme-customizer-toggle', $sidebarContent);
        self::assertStringContainsString("route('messages.index')", $mobileMenuContent);
        self::assertStringContainsString('data-theme-customizer-toggle', $mobileMenuContent);
    }

    public function testCategoryDetailSubforumsIncludeDataHrefAndEnableTurboBoost(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/categories/show.twig';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('data-href="{{ sanitize(fUrl) }}"', $content);
        self::assertStringNotContainsString('hx-boost="false"', $content);
        self::assertStringContainsString('<a href="{{ sanitize(fUrl) }}">{{ sanitize(fName) }}</a>', $content);
        self::assertStringContainsString('class="forum-row__subforum-link"', $content);
    }

    public function testBreadcrumbComponentEnablesTurboBoost(): void
    {
        $filePath = dirname(__DIR__, 2) . '/app/View/Components/Forum/BreadcrumbComponent.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringNotContainsString("hx-boost='false'", $content);
        self::assertStringContainsString('<a itemprop=\'item\' href=\'{$url}\'>', $content);
        self::assertStringContainsString('$parentId = is_object($cat) ? (int)($cat->parent_id ?? 0) : (int)($cat[\'parent_id\'] ?? 0);', $content);
    }

    public function testAppJsIncludesCategoryCardClickNavigationDelegation(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/assets/js/core/app.js';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('.category-card[data-href], .forum-row[data-href]', $content);
        self::assertStringContainsString('window.location.href = href;', $content);
    }
}
