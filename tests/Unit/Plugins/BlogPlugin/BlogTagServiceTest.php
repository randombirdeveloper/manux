<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Plugins\BlogPlugin\Application\Services\BlogSlugService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogTag;
use App\Plugins\BlogPlugin\Domain\Enums\BlogTagStyle;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BlogTagServiceTest extends TestCase
{
    private BlogTagRepositoryInterface $tagRepo;
    private BlogSlugService $slugService;
    private BlogTagService $service;

    protected function setUp(): void
    {
        $this->tagRepo = $this->createMock(BlogTagRepositoryInterface::class);
        $this->slugService = $this->createMock(BlogSlugService::class);
        $this->service = new BlogTagService($this->tagRepo, $this->slugService);
    }

    public function testCreateTagRequiresName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->createTag(['name' => '']);
    }

    public function testCreateTagSuccess(): void
    {
        $this->slugService->method('slugify')->with('PHP 8')->willReturn('php-8');
        $this->tagRepo->method('save')->willReturn(15);

        $tag = $this->service->createTag([
            'name' => 'PHP 8',
            'color' => '#8892bf',
            'style' => 'dark',
        ]);

        self::assertSame(15, $tag->getId());
        self::assertSame('php-8', $tag->getSlug());
        self::assertSame(BlogTagStyle::DARK, $tag->getStyle());
    }

    public function testUpdateTagThrowsWhenNotFound(): void
    {
        $this->tagRepo->method('findById')->with(99)->willReturn(null);

        $this->expectException(InvalidArgumentException::class);
        $this->service->updateTag(99, ['name' => 'Updated']);
    }

    public function testParseAndSyncDelegatesToRepo(): void
    {
        $tag1 = new BlogTag(1, 'default', 'php', 'php', '#64748b', BlogTagStyle::LIGHT, '2026-01-01', '2026-01-01');
        $tag2 = new BlogTag(2, 'default', 'security', 'security', '#64748b', BlogTagStyle::LIGHT, '2026-01-01', '2026-01-01');

        $this->tagRepo->expects(self::once())
            ->method('findOrCreateMultiple')
            ->with(['php', 'security'], 'default')
            ->willReturn([$tag1, $tag2]);

        $tags = $this->service->parseAndSync('php, security');
        self::assertCount(2, $tags);
    }
}
