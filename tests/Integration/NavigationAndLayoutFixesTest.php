<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

final class NavigationAndLayoutFixesTest extends TestCase
{
    public function testOverviewTopicRowIncludesHxBoostFalse(): void
    {
        $filePath = dirname(__DIR__, 2) . '/app/Plugins/ForumOverviewPlugin/Resources/views/partials/topic_row.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('hx-boost="false"', $content);
        self::assertStringContainsString('<a href="<?= sanitize($threadUrl) ?>" hx-boost="false">', $content);
        self::assertStringContainsString('class="overview-item__category" hx-boost="false">', $content);
    }

    public function testOverviewReplyRowIncludesHxBoostFalse(): void
    {
        $filePath = dirname(__DIR__, 2) . '/app/Plugins/ForumOverviewPlugin/Resources/views/partials/reply_row.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('hx-boost="false"', $content);
        self::assertStringContainsString('<a href="<?= sanitize($postUrl) ?>" hx-boost="false">', $content);
        self::assertStringContainsString('class="overview-item__category" hx-boost="false">', $content);
    }

    public function testOverviewShellIncludesHxBoostFalseOnNewTopic(): void
    {
        $filePath = dirname(__DIR__, 2) . '/app/Plugins/ForumOverviewPlugin/Resources/views/public/shell.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('overview-new-topic-btn" hx-boost="false"', $content);
    }

    public function testHeaderNavUserDropdownIncludesHxBoostFalse(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/header-nav.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('<div class="dropdown-menu dropdown-menu--right w-52" aria-labelledby="user-menu-button" hx-boost="false">', $content);
        self::assertStringContainsString('class="dropdown-item" hx-boost="false"', $content);
    }

    public function testHeaderCompactUserDropdownIncludesHxBoostFalse(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/header-compact.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('<div class="dropdown-menu dropdown-menu--right w-52" aria-labelledby="user-menu-button" hx-boost="false">', $content);
        self::assertStringContainsString('class="dropdown-item" hx-boost="false"', $content);
    }

    public function testHeaderMobileMenuUserSectionIncludesHxBoostFalse(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/header-mobile-menu.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('<div hx-boost="false">', $content);
        self::assertStringContainsString('class="mobile-nav-link" hx-boost="false"', $content);
    }

    public function testLayoutSidebarStatisticsContainerOverrides(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/assets/css/layout-sidebar.css';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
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

        $forumCss = (string)file_get_contents($forumCssPath);
        $communityCss = (string)file_get_contents($communityCssPath);

        self::assertStringContainsString('display: grid;', $forumCss);
        self::assertStringContainsString('display: grid;', $communityCss);
        self::assertStringContainsString('grid-template-columns: repeat(2, minmax(0, 1fr));', $forumCss);
        self::assertStringContainsString('grid-template-columns: repeat(2, minmax(0, 1fr));', $communityCss);
        self::assertStringContainsString('grid-template-columns: repeat(4, minmax(0, 1fr));', $forumCss);
        self::assertStringContainsString('grid-template-columns: repeat(4, minmax(0, 1fr));', $communityCss);
        self::assertStringContainsString('.site-shell:has(.thread-header-card) .site-statistics-section .site-container', $forumCss);
    }

    public function testThreadShowPlacesStatsInFullWidthContainer(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/threads/show.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('<div class="site-container pb-6 mx-auto w-full">', $content);
        self::assertStringContainsString('thread-detail__stats', $content);
    }

    public function testCategoryListComponentIncludesDataHrefAndHxBoostFalse(): void
    {
        $filePath = dirname(__DIR__, 2) . '/app/View/Components/Forum/CategoryListComponent.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString("data-href='{\$catUrl}'", $content);
        self::assertStringContainsString("class='category-card__title-link' hx-boost='false'", $content);
        self::assertStringContainsString("class='subcategory-pill' hx-boost='false'", $content);
    }

    public function testNavigationSidebarIncludesHxBoostFalseOnCategories(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/partials/navigation-sidebar.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('hx-boost="false"', $content);
    }

    public function testCategoryDetailSubforumsIncludeDataHrefAndHxBoostFalse(): void
    {
        $filePath = dirname(__DIR__, 2) . '/themes/default/categories/show.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString('data-href="<?= sanitize($fUrl) ?>"', $content);
        self::assertStringContainsString('<a href="<?= sanitize($fUrl) ?>" hx-boost="false">', $content);
        self::assertStringContainsString('class="forum-row__subforum-link" hx-boost="false"', $content);
    }

    public function testBreadcrumbComponentIncludesHxBoostFalse(): void
    {
        $filePath = dirname(__DIR__, 2) . '/app/View/Components/Forum/BreadcrumbComponent.php';
        self::assertFileExists($filePath);

        $content = (string)file_get_contents($filePath);
        self::assertStringContainsString("hx-boost='false'", $content);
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
