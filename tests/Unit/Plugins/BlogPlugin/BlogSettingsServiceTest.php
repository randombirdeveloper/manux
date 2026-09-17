<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSettingsRepositoryInterface;
use PHPUnit\Framework\TestCase;

class BlogSettingsServiceTest extends TestCase
{
    private BlogSettingsRepositoryInterface $repository;
    private BlogSettingsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = $this->createMock(BlogSettingsRepositoryInterface::class);
        $this->service = new BlogSettingsService($this->repository);
    }

    public function testGetReturnsDefaultWhenNotStored(): void
    {
        $this->repository->method('get')->with('default', 'slider_enabled')->willReturn(null);

        $result = $this->service->get('slider_enabled', null, 'default');

        $this->assertTrue($result);
    }

    public function testGetReturnsStoredValueWhenPresent(): void
    {
        $this->repository->method('get')->with('default', 'slider_limit')->willReturn(10);

        $result = $this->service->get('slider_limit', null, 'default');

        $this->assertSame(10, $result);
    }

    public function testAllMergesDefaultsWithStoredSettings(): void
    {
        $this->repository->method('all')->with('tenant-a')->willReturn([
            'slider_limit' => 8,
            'custom_key' => 'custom_val',
        ]);

        $all = $this->service->all('tenant-a');

        $this->assertSame(8, $all['slider_limit']);
        $this->assertTrue($all['slider_enabled']);
        $this->assertSame('custom_val', $all['custom_key']);
    }

    public function testSetCallsRepository(): void
    {
        $this->repository->expects($this->once())
            ->method('set')
            ->with('default', 'slider_autoplay', true);

        $this->service->set('slider_autoplay', true, 'default');
    }

    public function testSaveCallsSetMultiple(): void
    {
        $settings = ['posts_per_page' => 20, 'guest_comments' => false];

        $this->repository->expects($this->once())
            ->method('setMultiple')
            ->with('default', $settings);

        $this->service->save($settings, 'default');
    }
}
