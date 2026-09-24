<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Core\Container;
use App\Domain\Entities\Category;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use App\Plugins\MultiLanguageContentPlugin\MultiLanguageContentPlugin;
use App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class MultiLanguageContentPluginTest extends TestCase
{
    private MultiLanguageContentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MultiLanguageContentService();
    }

    public function testEncodeTranslationsProducesValidJson(): void
    {
        $input = [
            'tr' => 'Yazılım',
            'en' => 'Software',
            'de' => 'Software DE',
        ];

        $json = $this->service->encodeTranslations($input);
        self::assertJson($json);

        $decoded = json_decode($json, true);
        self::assertSame('Yazılım', $decoded['tr']);
        self::assertSame('Software', $decoded['en']);
        self::assertSame('Software DE', $decoded['de']);
    }

    public function testEncodeTranslationsSkipsEmptyValues(): void
    {
        $input = [
            'tr' => 'Yazılım',
            'en' => '   ',
            'de' => '',
        ];

        $json = $this->service->encodeTranslations($input);
        self::assertJson($json);

        $decoded = json_decode($json, true);
        self::assertSame('Yazılım', $decoded['tr']);
        self::assertArrayNotHasKey('en', $decoded);
        self::assertArrayNotHasKey('de', $decoded);
    }

    public function testDecodeTranslationsHandlesJsonAndPlainString(): void
    {
        $json = json_encode(['tr' => 'Başlık TR', 'en' => 'Title EN']);
        $decoded = $this->service->decodeTranslations($json);

        self::assertSame('Başlık TR', $decoded['tr']);
        self::assertSame('Title EN', $decoded['en']);

        $plain = 'Sıradan Metin';
        $decodedPlain = $this->service->decodeTranslations($plain);
        self::assertSame('Sıradan Metin', reset($decodedPlain));
    }

    public function testResolveReturnsTargetLocaleOrFallback(): void
    {
        $json = json_encode(['tr' => 'Türkçe', 'en' => 'English']);

        self::assertSame('English', $this->service->resolve($json, 'en'));
        self::assertSame('Türkçe', $this->service->resolve($json, 'tr'));
        self::assertSame('English', $this->service->resolve($json, 'fr'));

        $plain = 'Tekil Değer';
        self::assertSame('Tekil Değer', $this->service->resolve($plain, 'en'));
    }

    public function testLocalizedValueHelper(): void
    {
        $json = json_encode(['tr' => 'Türkçe Değer', 'en' => 'English Value']);

        self::assertSame('English Value', localized_value($json, 'en'));
        self::assertSame('Türkçe Değer', localized_value($json, 'tr'));
        self::assertSame('Tekil İsim', localized_value('Tekil İsim'));
        self::assertSame('', localized_value(null));
    }

    public function testCategoryLocalizedAccessors(): void
    {
        $category = new Category([
            'id' => 1,
            'name' => json_encode(['tr' => 'Teknoloji', 'en' => 'Technology']),
            'description' => json_encode(['tr' => 'Açıklama TR', 'en' => 'Description EN']),
        ]);

        self::assertSame('Technology', $category->getName('en'));
        self::assertSame('Teknoloji', $category->getName('tr'));
        self::assertSame('Description EN', $category->getDescription('en'));
        self::assertSame('Açıklama TR', $category->getDescription('tr'));

        $plainCategory = new Category([
            'id' => 2,
            'name' => 'Genel Forum',
            'description' => 'Genel sohbet',
        ]);

        self::assertSame('Genel Forum', $plainCategory->getName('en'));
        self::assertSame('Genel sohbet', $plainCategory->getDescription('en'));
    }

    public function testBlogPostRevisionLocalizedAccessors(): void
    {
        $revision = new BlogPostRevision(
            id: 10,
            postId: 5,
            revisionNumber: 1,
            authorId: 2,
            reviewerId: null,
            title: json_encode(['tr' => 'Blog Başlığı', 'en' => 'Blog Title']),
            excerpt: json_encode(['tr' => 'Özet TR', 'en' => 'Summary EN']),
            content: json_encode(['tr' => 'İçerik TR', 'en' => 'Content EN']),
            coverImagePath: null,
            status: BlogReviewStatus::APPROVED,
            version: 1,
            feedbackNote: null,
            createdAt: '2026-09-18 12:00:00',
            updatedAt: '2026-09-18 12:00:00'
        );

        self::assertSame('Blog Title', $revision->getTitle('en'));
        self::assertSame('Blog Başlığı', $revision->getTitle('tr'));
        self::assertSame('Summary EN', $revision->getExcerpt('en'));
        self::assertSame('Content EN', $revision->getContent('en'));

        self::assertStringContainsString('Blog Title', $revision->getRawTitle());
        self::assertStringContainsString('Summary EN', $revision->getRawExcerpt() ?? '');
        self::assertStringContainsString('Content EN', $revision->getRawContent());
    }

    public function testPluginLifecycleAttachAndDetach(): void
    {
        $container = new Container();
        $plugin = new MultiLanguageContentPlugin($container);

        $plugin->register($container);
        $plugin->boot($container);

        self::assertTrue($plugin->isAttached());

        $engine = ThemeHookEngine::getInstance();
        $categoryTabs = $engine->renderHook('category_form_name_tabs', ['category' => null, 'isEdit' => false]);
        self::assertNotEmpty($categoryTabs);
        self::assertStringContainsString('categoryMultiLangTabsContainer', $categoryTabs);

        $blogTabs = $engine->renderHook('blog_editor_content_tabs', ['revision' => null]);
        self::assertNotEmpty($blogTabs);
        self::assertStringContainsString('blogMultiLangTabsContainer', $blogTabs);

        $plugin->detach();
        self::assertFalse($plugin->isAttached());

        $categoryTabsDetached = $engine->renderHook('category_form_name_tabs', ['category' => null, 'isEdit' => false]);
        self::assertSame('', $categoryTabsDetached);

        $blogTabsDetached = $engine->renderHook('blog_editor_content_tabs', ['revision' => null]);
        self::assertSame('', $blogTabsDetached);
    }
}
