<?php

declare(strict_types=1);

namespace Tests\Integration\Admin;

use App\Application\Services\MediaPresetService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\MediaPreset;
use App\Http\Controllers\Admin\AdminMediaPresetController;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Infrastructure\Persistence\DatabaseMediaPresetRepository;
use PHPUnit\Framework\TestCase;

final class AdminMediaPresetManagementTest extends TestCase
{
    private Connection $connection;
    private DatabaseMediaPresetRepository $repository;
    private MediaPresetService $service;
    private AdminMediaPresetController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->repository = new DatabaseMediaPresetRepository($this->connection->getPdo());
        $this->service = new MediaPresetService($this->repository);

        $translator = new Translator();
        $responder = new AdminResponder(new \App\View\TemplateEngine(), $translator);
        $this->controller = new AdminMediaPresetController($this->service, $responder, $translator);
    }

    public function testPresetCreationAndListing(): void
    {
        $preset = new MediaPreset();
        $preset->type = 'avatar';
        $preset->slug = 'test_character';
        $preset->title = 'Test Character';
        $preset->category = 'male';
        $preset->image_path = '/assets/media/avatars/test_character.webp';
        $preset->is_active = 1;

        $this->repository->save($preset);
        $this->assertGreaterThan(0, $preset->id);

        $avatars = $this->service->getAllAvatars();
        $this->assertArrayHasKey('test_character', $avatars);
        $this->assertSame('Test Character', $avatars['test_character']['name']);
        $this->assertSame('male', $avatars['test_character']['gender']);
        $this->assertTrue($this->service->hasAvatar('test_character'));
    }

    public function testPresetToggleActiveStatus(): void
    {
        $preset = new MediaPreset();
        $preset->type = 'banner';
        $preset->slug = 'test_series';
        $preset->title = 'Test Series Banner';
        $preset->category = 'anime';
        $preset->image_path = '/assets/media/banners/test_series.webp';
        $preset->is_active = 1;
        $this->repository->save($preset);

        $this->assertTrue($this->service->togglePreset($preset->id));
        $reloaded = $this->repository->findById($preset->id);
        $this->assertNotNull($reloaded);
        $this->assertSame(0, $reloaded->is_active);

        $bannersActiveOnly = $this->service->getAllBanners(null, true);
        $this->assertArrayNotHasKey('test_series', $bannersActiveOnly);

        $bannersAll = $this->service->getAllBanners(null, false);
        $this->assertArrayHasKey('test_series', $bannersAll);
    }

    public function testPresetDeletion(): void
    {
        $preset = new MediaPreset();
        $preset->type = 'avatar';
        $preset->slug = 'to_delete';
        $preset->title = 'To Delete';
        $preset->category = 'other';
        $preset->image_path = '/assets/media/avatars/to_delete.webp';
        $preset->is_active = 1;
        $this->repository->save($preset);
        $id = $preset->id;

        $this->assertTrue($this->service->deletePreset($id));
        $this->assertNull($this->repository->findById($id));
    }

    public function testAdminControllerIndexRendersView(): void
    {
        $request = new Psr7Request('GET', '/admin/media/presets');
        $response = $this->controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('tab-btn-avatars', $body);
        $this->assertStringContainsString('tab-btn-banners', $body);
        $this->assertStringContainsString('modal-add-avatar', $body);
        $this->assertStringContainsString('modal-add-banner', $body);
    }

    public function testAdminControllerStoreValidationFailsOnEmptyName(): void
    {
        $request = new Psr7Request(
            'POST',
            '/admin/media/presets/store',
            ['Content-Type' => 'application/json'],
            json_encode(['type' => 'avatar', 'name' => ''])
        );

        $response = $this->controller->store($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testAdminControllerToggleAndRedirects(): void
    {
        $preset = new MediaPreset();
        $preset->type = 'avatar';
        $preset->slug = 'toggle_test';
        $preset->title = 'Toggle Test';
        $preset->category = 'male';
        $preset->image_path = '/assets/media/avatars/toggle_test.webp';
        $preset->is_active = 1;
        $this->repository->save($preset);

        $request = new Psr7Request(
            'POST',
            '/admin/media/presets/toggle',
            ['Content-Type' => 'application/json'],
            json_encode(['id' => $preset->id])
        );

        $response = $this->controller->toggle($request);
        $this->assertSame(302, $response->getStatusCode());

        $updated = $this->repository->findById($preset->id);
        $this->assertNotNull($updated);
        $this->assertSame(0, $updated->is_active);
    }

    public function testAdminControllerDeleteAndRedirects(): void
    {
        $preset = new MediaPreset();
        $preset->type = 'banner';
        $preset->slug = 'delete_test';
        $preset->title = 'Delete Test';
        $preset->category = 'manga';
        $preset->image_path = '/assets/media/banners/delete_test.webp';
        $preset->is_active = 1;
        $this->repository->save($preset);

        $request = new Psr7Request(
            'DELETE',
            '/admin/media/presets/delete',
            ['Content-Type' => 'application/json'],
            json_encode(['id' => $preset->id])
        );

        $response = $this->controller->delete($request);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertNull($this->repository->findById($preset->id));
    }
}
