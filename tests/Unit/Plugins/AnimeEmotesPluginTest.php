<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Core\Container;
use App\Events\Hook;
use App\Plugins\AnimeEmotesPlugin\AnimeEmotesPlugin;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmote;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteCategory;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteRepositoryInterface;
use App\Plugins\AnimeEmotesPlugin\Services\EmoteCatalogService;
use App\Plugins\AnimeEmotesPlugin\Services\EmoteParser;
use App\Plugins\AnimeEmotesPlugin\Services\EmoteUploader;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class AnimeEmotesPluginTest extends TestCase
{
    private EmoteCatalogService $catalog;
    private EmoteParser $parser;
    private AnimeEmoteRepositoryInterface $fakeRepo;

    protected function setUp(): void
    {
        parent::setUp();
        Hook::clearHooks();
        ThemeHookEngine::getInstance()->clear();

        $this->fakeRepo = new class () implements AnimeEmoteRepositoryInterface {
            private array $emotes = [];
            private array $categories = [];

            public function __construct()
            {
                $this->emotes[] = new AnimeEmote(
                    id: 1,
                    tenantId: 'default',
                    categoryId: 1,
                    code: ':anya_smug:',
                    name: 'Anya Smug',
                    type: 'emoji',
                    url: '/uploads/emotes/default/anya.webp',
                    thumbnailUrl: '/uploads/emotes/default/anya.webp',
                    width: 32,
                    height: 32,
                    isAnimated: false,
                    isActive: true,
                    orderNum: 0
                );
                $this->emotes[] = new AnimeEmote(
                    id: 2,
                    tenantId: 'default',
                    categoryId: 1,
                    code: ':chika_dance:',
                    name: 'Chika Dance',
                    type: 'gif',
                    url: '/uploads/emotes/default/chika.gif',
                    thumbnailUrl: '/uploads/emotes/default/thumb_chika.webp',
                    width: 120,
                    height: 120,
                    isAnimated: true,
                    isActive: true,
                    orderNum: 1
                );
                $this->categories[] = new AnimeEmoteCategory(
                    id: 1,
                    tenantId: 'default',
                    name: 'SPY x FAMILY',
                    slug: 'spy-family'
                );
            }

            public function findActiveByTenant(string $tenantId): array
            {
                return $this->emotes;
            }
            public function findById(int $id, string $tenantId = 'default'): ?AnimeEmote
            {
                return $this->emotes[0] ?? null;
            }
            public function findByCode(string $tenantId, string $code): ?AnimeEmote
            {
                foreach ($this->emotes as $e) {
                    if ($e->code === $code) {
                        return $e;
                    }
                }
                return null;
            }
            public function findByCategory(string $tenantId, int $categoryId): array
            {
                return $this->emotes;
            }
            public function findAll(string $tenantId = 'default', int $limit = 100, int $offset = 0): array
            {
                return $this->emotes;
            }
            public function countAll(string $tenantId = 'default'): int
            {
                return count($this->emotes);
            }
            public function save(AnimeEmote $emote): AnimeEmote
            {
                $this->emotes[] = $emote;
                return $emote;
            }
            public function delete(int $id, string $tenantId = 'default'): bool
            {
                return true;
            }
            public function findAllCategories(string $tenantId = 'default'): array
            {
                return $this->categories;
            }
            public function findCategoryById(int $id, string $tenantId = 'default'): ?AnimeEmoteCategory
            {
                return $this->categories[0] ?? null;
            }
            public function saveCategory(AnimeEmoteCategory $category): AnimeEmoteCategory
            {
                return $category;
            }
            public function deleteCategory(int $id, string $tenantId = 'default'): bool
            {
                return true;
            }
            public function updateOrder(int $id, int $orderNum, string $tenantId = 'default'): bool
            {
                return true;
            }
        };

        $cacheDir = sys_get_temp_dir() . '/test_emotes_cache_' . uniqid();
        $this->catalog = new EmoteCatalogService($this->fakeRepo, $cacheDir);
        $this->parser = new EmoteParser($this->catalog);

        $plugin = new AnimeEmotesPlugin();
        $container = new Container();
        $container->instance(AnimeEmoteRepositoryInterface::class, $this->fakeRepo);
        $container->instance(EmoteCatalogService::class, $this->catalog);
        $container->instance(EmoteParser::class, $this->parser);
        $plugin->register($container);
        $plugin->boot($container);
    }

    protected function tearDown(): void
    {
        $plugin = new AnimeEmotesPlugin();
        $plugin->detach();
        Hook::clearHooks();
        parent::tearDown();
    }

    public function testEmoteParserConvertsInlineEmoji(): void
    {
        $input = 'Hello world :anya_smug: check this out!';
        $output = $this->parser->parse($input, 'default');

        self::assertStringContainsString('class="anime-emote anime-emote--inline"', $output);
        self::assertStringContainsString('src="/uploads/emotes/default/anya.webp"', $output);
        self::assertStringContainsString('alt=":anya_smug:"', $output);
    }

    public function testEmoteParserConvertsReactionGif(): void
    {
        $input = 'Dance time :chika_dance:!';
        $output = $this->parser->parse($input, 'default');

        self::assertStringContainsString('class="anime-gif-container"', $output);
        self::assertStringContainsString('class="anime-emote anime-emote--gif"', $output);
        self::assertStringContainsString('src="/uploads/emotes/default/chika.gif"', $output);
        self::assertStringContainsString('GIF', $output);
    }

    public function testEmoteParserLeavesUnknownShortcodesIntact(): void
    {
        $input = 'This is :unknown_emote: not real.';
        $output = $this->parser->parse($input, 'default');

        self::assertSame($input, $output);
    }

    public function testEmoteParserStripShortcodes(): void
    {
        $input = 'Hello :anya_smug: and :chika_dance: bye';
        $output = $this->parser->stripShortcodes($input, 'default');

        self::assertStringNotContainsString(':anya_smug:', $output);
        self::assertStringNotContainsString(':chika_dance:', $output);
    }

    public function testGracefulFallbackWhenPluginDetached(): void
    {
        $plugin = new AnimeEmotesPlugin();
        $plugin->detach();

        self::assertFalse(AnimeEmotesPlugin::isAttached());

        $input = 'Look at :anya_smug: here.';
        $output = $this->parser->parse($input, 'default');

        self::assertSame($input, $output);
    }

    public function testCatalogSearch(): void
    {
        $results = $this->catalog->search('default', 'anya');
        self::assertCount(1, $results);
        self::assertSame(':anya_smug:', $results[0]['code']);

        $emptyResults = $this->catalog->search('default', 'nonexistent');
        self::assertCount(0, $emptyResults);
    }

    public function testEmoteUploaderRejectsInvalidMime(): void
    {
        $uploader = new EmoteUploader();
        $this->expectException(\RuntimeException::class);

        $fakeFile = [
            'name' => 'bad.exe',
            'type' => 'application/x-msdownload',
            'tmp_name' => '',
            'error' => UPLOAD_ERR_NO_FILE,
            'size' => 1024,
        ];

        $uploader->upload($fakeFile);
    }

    public function testThemeHookEngineRendersToolbarButton(): void
    {
        $engine = ThemeHookEngine::getInstance();
        $rendered = $engine->renderHook('threads_editor_toolbar');

        self::assertStringContainsString('data-anime-emotes-trigger="true"', $rendered);
        self::assertStringContainsString('fa-wand-magic-sparkles', $rendered);
    }

    public function testThemeHookEngineRendersBlogCommentToolbarWithLabel(): void
    {
        $engine = ThemeHookEngine::getInstance();
        $rendered = $engine->renderHook('blog_comment_toolbar', ['#comment-content', ['show_label' => true]]);

        self::assertStringContainsString('data-anime-emotes-trigger="true"', $rendered);
        self::assertStringContainsString('data-target-input="#comment-content"', $rendered);
        self::assertStringContainsString('wysiwyg-btn__label', $rendered);
    }
}
