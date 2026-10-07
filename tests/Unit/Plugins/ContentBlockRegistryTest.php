<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Plugins\Contracts\ContentBlockContributorInterface;
use App\Plugins\Registry\ContentBlockRegistry;
use PHPUnit\Framework\TestCase;

final class ContentBlockRegistryTest extends TestCase
{
    private ContentBlockRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = new ContentBlockRegistry();
    }

    public function testRegisterAndRenderBlock(): void
    {
        $contributor = new class () implements ContentBlockContributorInterface {
            public function getContentBlockTypes(): array
            {
                return ['custom_sample'];
            }

            public function renderContentBlock(string $type, array $attributes, string $content, ?int $userId = null): string
            {
                return '<div class="custom-block">' . $content . '</div>';
            }

            public function renderContentBlockPlaceholder(string $type, array $attributes = []): string
            {
                return '<div class="custom-placeholder">Unavailable</div>';
            }
        };

        $this->registry->registerBlock('custom_sample', $contributor, 'sample-plugin');
        self::assertTrue($this->registry->hasBlock('custom_sample'));

        $rendered = $this->registry->render('custom_sample', [], 'Hello World');
        self::assertStringContainsString('custom-block', $rendered);
        self::assertStringContainsString('Hello World', $rendered);
    }

    public function testRenderUnregisteredBlockReturnsDefaultPlaceholder(): void
    {
        $rendered = $this->registry->render('unknown_block_999', [], '');
        self::assertStringContainsString('content-block-placeholder', $rendered);
    }
}
