<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Entities\Category;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\View\Theme\HeaderConfig;
use PHPUnit\Framework\TestCase;

class HeaderConfigTest extends TestCase
{
    protected function setUp(): void
    {
        HeaderConfig::reset();
    }

    protected function tearDown(): void
    {
        HeaderConfig::reset();
    }

    public function testDefaultConfigurationStructure(): void
    {
        $config = new HeaderConfig(null, null);

        $this->assertSame('classic', $config->get('header_type'));
        $this->assertTrue($config->isSticky());
        $this->assertNotEmpty($config->getPrimaryNav());
        $this->assertSame('components.navbar.brand', $config->get('logo.text_key'));
        $this->assertTrue($config->get('utility_bar.language_selector'));
        $this->assertTrue($config->get('utility_bar.notifications'));
    }

    public function testDotNotationRetrieval(): void
    {
        $config = new HeaderConfig(null, null);

        $this->assertSame('fa-fire-flame-curved', $config->get('logo.icon'));
        $this->assertSame('fallback-val', $config->get('non.existent.path', 'fallback-val'));
    }

    public function testPopularCategoriesFiltering(): void
    {
        $popularActiveCat = new Category();
        $popularActiveCat->id = 10;
        $popularActiveCat->name = 'Popular Active';
        $popularActiveCat->slug = 'popular-active';
        $popularActiveCat->is_popular = true;
        $popularActiveCat->is_active = true;

        $catRepo = $this->createMock(CategoryRepositoryInterface::class);
        $catRepo->expects($this->once())
            ->method('findBy')
            ->with(
                ['is_popular' => 1, 'is_active' => 1],
                ['order_position' => 'ASC', 'id' => 'ASC'],
                8
            )
            ->willReturn([$popularActiveCat]);

        $config = new HeaderConfig(null, $catRepo);
        $popular = $config->getPopularCategories(8);

        $this->assertCount(1, $popular);
        $this->assertSame('Popular Active', $popular[0]->name);
        $this->assertTrue($popular[0]->is_popular);
    }
}
