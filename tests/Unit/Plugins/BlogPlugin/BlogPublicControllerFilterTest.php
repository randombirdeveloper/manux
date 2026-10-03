<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Http\Psr7Request;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogCommentService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostEnricher;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogMediaService;
use App\Plugins\BlogPlugin\Application\Services\BlogSeoService;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogSlugService;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;
use App\Plugins\BlogPlugin\Domain\Enums\BlogSearchScope;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCategoryRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use App\Plugins\BlogPlugin\HTTP\Controllers\BlogPublicController;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class BlogPublicControllerFilterTest extends TestCase
{
    private BlogPublicController $controller;

    protected function setUp(): void
    {
        $this->controller = new BlogPublicController(
            $this->createMock(BlogPostRepositoryInterface::class),
            $this->createMock(BlogPostRevisionRepositoryInterface::class),
            $this->createMock(BlogCategoryService::class),
            $this->createMock(BlogTagRepositoryInterface::class),
            $this->createMock(BlogCommentService::class),
            $this->createMock(BlogStatsService::class),
            $this->createMock(BlogSlugService::class),
            $this->createMock(BlogSeoService::class),
            $this->createMock(BlogSettingsService::class),
            $this->createMock(BlogMediaService::class),
            $this->createMock(TemplateEngine::class)
        );
    }

    public function testExtractFilterParamsPreservesValidDateRange(): void
    {
        $method = new ReflectionMethod(BlogPublicController::class, 'extractFilterParams');
        $method->setAccessible(true);

        $request = (new Psr7Request('GET', '/blog'))->withQueryParams([
            'date_from' => '2026-01-01',
            'date_to' => '2026-01-31',
            'sort' => 'popular',
            'q' => 'architecture',
            'scope' => 'title',
        ]);

        $params = $method->invoke($this->controller, $request);

        self::assertSame('2026-01-01', $params['date_from']);
        self::assertSame('2026-01-31', $params['date_to']);
        self::assertSame('popular', $params['order_by']);
        self::assertSame('architecture', $params['search']);
        self::assertSame(BlogSearchScope::TITLE, $params['scope']);
    }

    public function testExtractFilterParamsResetsDateToWhenDateFromIsGreater(): void
    {
        $method = new ReflectionMethod(BlogPublicController::class, 'extractFilterParams');
        $method->setAccessible(true);

        $request = (new Psr7Request('GET', '/blog'))->withQueryParams([
            'date_from' => '2026-05-10',
            'date_to' => '2026-05-01',
        ]);

        $params = $method->invoke($this->controller, $request);

        self::assertSame('2026-05-10', $params['date_from']);
        self::assertNull($params['date_to']);
    }

    public function testExtractFilterParamsMapsDateSortToNewestAndEnsuresMinPage(): void
    {
        $method = new ReflectionMethod(BlogPublicController::class, 'extractFilterParams');
        $method->setAccessible(true);

        $request = (new Psr7Request('GET', '/blog'))->withQueryParams([
            'sort' => 'date',
            'page' => '-5',
        ]);

        $params = $method->invoke($this->controller, $request);

        self::assertSame('newest', $params['order_by']);
        self::assertSame(1, $params['page']);
        self::assertSame(BlogSearchScope::GENERAL, $params['scope']);
    }
}
