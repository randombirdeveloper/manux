<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Admin\AdminSocialController;
use App\Http\Psr7Request;
use App\Plugins\SocialMediaPlugin\SocialMediaPlugin;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class AdminSocialControllerTest extends TestCase
{
    private Connection $connection;
    private SettingsSchemaManager $settingsManager;
    private AdminSocialController $controller;

    public function setUp(): void
    {
        SettingsSchemaManager::$dbCache = null;
        $this->connection = new Connection(['driver' => 'memory']);
        $em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->settingsManager = new SettingsSchemaManager(new \App\Infrastructure\Persistence\EntityManagerSettingsRepository($em));
        $translator = new \App\I18n\Translator();
        $this->controller = new AdminSocialController(
            new \App\Application\Admin\Social\SocialLinkService($this->settingsManager),
            new \App\Http\Responders\AdminResponder(new \App\View\TemplateEngine(), $translator),
            $translator
        );

        $plugin = new SocialMediaPlugin();
        $plugin->boot(\App\Core\Container::getInstance());
    }

    public function testAdminSocialControllerIndexAndAdd(): void
    {
        $indexResp = $this->controller->index(new Psr7Request('GET', route_path('admin.social.store')));
        $this->assertSame(200, $indexResp->getStatusCode());

        $addResp = $this->controller->add(new Psr7Request('GET', route_path('admin.social.add')));
        $this->assertSame(200, $addResp->getStatusCode());
    }

    public function testAdminSocialControllerStoreAndValidation(): void
    {
        $invalidReq = (new Psr7Request('POST', route_path('admin.social.store')))->withParsedBody([
            'platform' => 'unsupported_platform',
            'url' => 'https://example.com',
        ]);
        $invalidResp = $this->controller->store($invalidReq);
        $this->assertSame(302, $invalidResp->getStatusCode());
        $this->assertNotEmpty($_SESSION['flash_error'] ?? '');

        $invalidUrlReq = (new Psr7Request('POST', route_path('admin.social.store')))->withParsedBody([
            'platform' => 'instagram',
            'url' => 'not-a-valid-url',
        ]);
        $invalidUrlResp = $this->controller->store($invalidUrlReq);
        $this->assertSame(302, $invalidUrlResp->getStatusCode());

        $validReq = (new Psr7Request('POST', route_path('admin.social.store')))->withParsedBody([
            'platform' => 'instagram',
            'url' => 'https://instagram.com/forum_official',
            'sort_order' => 1,
        ]);
        $validResp = $this->controller->store($validReq);
        $this->assertSame(302, $validResp->getStatusCode());

        $links = $this->controller->getLinks();
        $this->assertNotEmpty($links);

        $found = null;
        foreach ($links as $l) {
            if ($l['platform'] === 'instagram') {
                $found = $l;
                break;
            }
        }

        $this->assertNotNull($found);
        $this->assertSame('instagram', $found['platform']);
        $this->assertSame('Instagram', $found['label']);
        $this->assertSame('fa-brands fa-instagram', $found['icon']);
        $this->assertSame('https://instagram.com/forum_official', $found['url']);
    }

    public function testAdminSocialControllerEditAndUpdate(): void
    {
        $this->controller->saveLinks([
            ['id' => 'soc_test1', 'platform' => 'discord', 'url' => 'https://discord.gg/forum', 'sort_order' => 1],
        ]);

        $editResp = $this->controller->edit(new Psr7Request('GET', route_path('admin.social.edit', ['id' => 'soc_test1'])), 'soc_test1');
        $this->assertSame(200, $editResp->getStatusCode());

        $updateReq = (new Psr7Request('POST', route_path('admin.social.update', ['id' => 'soc_test1'])))->withParsedBody([
            'platform' => 'threads',
            'url' => 'https://threads.net/@forum',
            'sort_order' => 1,
        ]);
        $updateResp = $this->controller->update($updateReq, 'soc_test1');
        $this->assertSame(302, $updateResp->getStatusCode());

        $links = $this->controller->getLinks();
        $this->assertSame('threads', $links[0]['platform']);
        $this->assertSame('Threads', $links[0]['label']);
        $this->assertSame('https://threads.net/@forum', $links[0]['url']);
    }

    public function testAdminSocialControllerDestroyAndReorder(): void
    {
        $this->controller->saveLinks([
            ['id' => 'soc_item1', 'platform' => 'github', 'url' => 'https://github.com/test', 'sort_order' => 1],
            ['id' => 'soc_item2', 'platform' => 'youtube', 'url' => 'https://youtube.com/test', 'sort_order' => 2],
        ]);

        $reorderReq = (new Psr7Request('POST', route_path('admin.social.reorder')))->withParsedBody([
            'id' => 'soc_item2',
            'direction' => 'up',
        ]);
        $reorderResp = $this->controller->reorder($reorderReq);
        $this->assertSame(302, $reorderResp->getStatusCode());

        $reordered = $this->controller->getLinks();
        $this->assertSame('youtube', $reordered[0]['platform']);
        $this->assertSame('github', $reordered[1]['platform']);

        $delResp = $this->controller->destroy(new Psr7Request('POST', route_path('admin.social.delete', ['id' => 'soc_item1'])), 'soc_item1');
        $this->assertSame(302, $delResp->getStatusCode());

        $afterDel = $this->controller->getLinks();
        $this->assertCount(1, $afterDel);
        $this->assertSame('youtube', $afterDel[0]['platform']);
    }

    public function testSocialLinksGlobalHelper(): void
    {
        $this->controller->saveLinks([
            ['id' => 'soc_help1', 'platform' => 'tiktok', 'url' => 'https://tiktok.com/@forum', 'sort_order' => 1],
        ]);

        $links = social_links();
        $this->assertIsArray($links);
        $this->assertNotEmpty($links);
        $this->assertSame('tiktok', $links[0]['platform']);
        $this->assertSame('fa-brands fa-tiktok', $links[0]['icon']);
    }

    public function testAdminSocialControllerReorderAjax(): void
    {
        $this->controller->saveLinks([
            ['id' => 'soc_item1', 'platform' => 'github', 'url' => 'https://github.com/test', 'sort_order' => 1],
            ['id' => 'soc_item2', 'platform' => 'youtube', 'url' => 'https://youtube.com/test', 'sort_order' => 2],
            ['id' => 'soc_item3', 'platform' => 'discord', 'url' => 'https://discord.gg/test', 'sort_order' => 3],
        ]);

        $reorderReq = (new Psr7Request('POST', route_path('admin.social.reorder_ajax')))->withParsedBody([
            'order' => ['soc_item3', 'soc_item1', 'soc_item2'],
        ]);
        $reorderResp = $this->controller->reorderAjax($reorderReq);
        $this->assertSame(200, $reorderResp->getStatusCode());

        $data = json_decode((string)$reorderResp->getBody(), true);
        $this->assertTrue($data['success']);

        $links = $this->controller->getLinks();
        $this->assertSame('discord', $links[0]['platform']);
        $this->assertSame('github', $links[1]['platform']);
        $this->assertSame('youtube', $links[2]['platform']);
    }
}
