<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\BlogPlugin;

use PHPUnit\Framework\TestCase;

final class BlogViewModeIntegrationTest extends TestCase
{
    public function testViewTemplateContainsLayoutModeSlotsAndAttributes(): void
    {
        $viewFile = dirname(__DIR__, 4) . '/app/Plugins/BlogPlugin/Resources/views/frontend/index.twig';
        self::assertFileExists($viewFile);

        $content = (string)file_get_contents($viewFile);

        self::assertStringContainsString('data-layout-mode="{{ sanitize(layoutMode) }}"', $content);
        self::assertStringContainsString('blog-view-toggle', $content);
        self::assertStringContainsString('data-blog-view-mode="top"', $content);
        self::assertStringContainsString('data-blog-view-mode="sidebar"', $content);
        self::assertStringContainsString('aria-pressed="{{ layoutMode == \'top\' ? \'true\' : \'false\' }}"', $content);
        self::assertStringContainsString('aria-pressed="{{ layoutMode == \'sidebar\' ? \'true\' : \'false\' }}"', $content);
        self::assertStringContainsString('id="blog-filters-top-slot"', $content);
        self::assertStringContainsString('id="blog-sidebar-slot"', $content);
        self::assertStringContainsString('id="blog-widgets-bottom-slot"', $content);
        self::assertStringContainsString('id="blog-filter-form"', $content);
        self::assertStringContainsString('id="blog-widgets-container"', $content);
    }

    public function testViewTemplateContainsModernFilterFormAndToggleElements(): void
    {
        $viewFile = dirname(__DIR__, 4) . '/app/Plugins/BlogPlugin/Resources/views/frontend/index.twig';
        self::assertFileExists($viewFile);

        $content = (string)file_get_contents($viewFile);

        self::assertStringContainsString('id="blog-filter-toggle"', $content);
        self::assertStringContainsString('id="blog-filter-fields-panel"', $content);
        self::assertStringContainsString('blog-filter-form__search-wrap', $content);
        self::assertStringContainsString('blog-filter-form__input-group', $content);
        self::assertStringContainsString('blog-filter-field--scope', $content);
        self::assertStringContainsString('id="filter-scope"', $content);
        self::assertStringContainsString('blog-filter-field--date-range', $content);
        self::assertStringContainsString('blog-filter-apply-btn', $content);
        self::assertStringContainsString('blog-filter-clear-btn', $content);
        self::assertStringContainsString('blog-active-filters', $content);
        self::assertStringContainsString('blog-filter-badge', $content);
        self::assertStringContainsString('blog-filter-clear-all', $content);
    }

    public function testLanguageFilesContainAllRequiredFilterKeys(): void
    {
        $langBase = dirname(__DIR__, 4) . '/app/Plugins/BlogPlugin/Resources/lang';
        $locales = ['en', 'tr', 'de'];
        $requiredKeys = [
            'filters',
            'toggle_filters',
            'remove_filter',
            'date_range',
            'search_button',
            'all_categories',
            'all_tags',
            'apply_filters',
            'clear_filters',
            'active_filters',
        ];

        foreach ($locales as $locale) {
            $langFile = $langBase . '/' . $locale . '/blog.php';
            self::assertFileExists($langFile);

            $data = \App\Core\FileLoader::load($langFile);
            self::assertIsArray($data);
            self::assertArrayHasKey('common', $data);

            foreach ($requiredKeys as $key) {
                self::assertArrayHasKey($key, $data['common'], "Locale {$locale} is missing key {$key}");
                self::assertNotEmpty($data['common'][$key], "Locale {$locale} has empty key {$key}");
            }

            self::assertArrayHasKey('posts_count', $data['common'], "Locale {$locale} is missing posts_count");
            self::assertArrayHasKey('search_results', $data['common'], "Locale {$locale} is missing search_results");
            self::assertArrayHasKey('author', $data);
            self::assertArrayHasKey('write_blog', $data['author'], "Locale {$locale} is missing write_blog in author");
        }
    }

    public function testViewTemplateContainsBreadcrumbAndHeaderCardElements(): void
    {
        $viewFile = dirname(__DIR__, 4) . '/app/Plugins/BlogPlugin/Resources/views/frontend/index.twig';
        self::assertFileExists($viewFile);

        $content = (string)file_get_contents($viewFile);

        self::assertStringContainsString('blog-breadcrumb-wrap', $content);
        self::assertStringContainsString("render_partial('breadcrumbs'", $content);
        self::assertStringContainsString('blog-header-card', $content);
        self::assertStringContainsString('blog-header-card__left', $content);
        self::assertStringContainsString('blog-header-card__icon-box', $content);
        self::assertStringContainsString('fa-newspaper', $content);
        self::assertStringContainsString('blog-header-card__title', $content);
        self::assertStringContainsString('blog-header-card__count', $content);
        self::assertStringContainsString('blog-header-card__right', $content);
        self::assertStringContainsString('blog-header-card__btn', $content);
        self::assertStringContainsString('canCreateBlog', $content);
    }
}
