<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Psr7Request;
use App\Plugins\SiteSeoPlugin\Controllers\AdminSiteSeoController;
use App\Plugins\SiteSeoPlugin\Services\SiteSeoService;
use App\Plugins\SiteSeoPlugin\SiteSeoPlugin;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class SiteSeoPluginTest extends TestCase
{
    private Connection $connection;
    private SiteSeoService $service;
    private AdminSiteSeoController $controller;
    private SiteSeoPlugin $plugin;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->service = new SiteSeoService($this->connection);
        $this->controller = new AdminSiteSeoController(null, null, $this->service);
        $this->plugin = new SiteSeoPlugin();

        Container::getInstance()->instance(Connection::class, $this->connection);
        Container::getInstance()->instance(SiteSeoService::class, $this->service);
    }

    public function testSiteSeoPluginLifecycleAndMetadata(): void
    {
        $this->assertSame('site_seo', $this->plugin->getSlug());
        $this->assertNotEmpty($this->plugin->getName());
        $this->assertNotEmpty($this->plugin->getAuthor());
        $this->assertNotEmpty($this->plugin->getDescription());
        $this->assertCount(1, $this->plugin->getMigrations());

        $container = Container::getInstance();
        $this->plugin->register($container);
        $this->plugin->boot($container);

        $this->assertTrue(SiteSeoPlugin::isAttached());

        $this->plugin->detach();
        $this->assertFalse(SiteSeoPlugin::isAttached());
    }

    public function testSiteSeoSettingsCrudAndHeadHook(): void
    {
        $container = Container::getInstance();
        $this->plugin->register($container);
        $this->plugin->boot($container);

        $this->service->saveSettings('global', [
            'meta_title' => 'Global Forum Hub',
            'meta_description' => 'The ultimate forum community.',
            'meta_keywords' => 'forum, discussions, community',
            'og_title' => 'Global Forum OG Card',
            'og_description' => 'Join the global community today.',
            'og_image' => 'https://forum.local/og-global.png',
            'canonical_url' => 'https://forum.local',
            'structured_data' => '{"@context":"https://schema.org","@type":"WebSite"}',
        ]);

        $settings = $this->service->getSettings('global');
        $this->assertNotNull($settings);
        $this->assertSame('Global Forum Hub', $settings['meta_title']);
        $this->assertSame('https://forum.local', $settings['canonical_url']);

        $headOutput = ThemeHookEngine::getInstance()->renderHook('site_head_meta', ['page' => 'global']);
        $this->assertStringContainsString('The ultimate forum community', $headOutput);
        $this->assertStringContainsString('Global Forum OG Card', $headOutput);
        $this->assertStringContainsString('https://forum.local/og-global.png', $headOutput);
        $this->assertStringContainsString('application/ld+json', $headOutput);

        $adminIndex = $this->controller->index(new Psr7Request('GET', route_path('admin.plugins.site_seo.update')));
        $this->assertSame(200, $adminIndex->getStatusCode());

        $this->plugin->detach();
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('site_head_meta', ['page' => 'global']));
    }
}
