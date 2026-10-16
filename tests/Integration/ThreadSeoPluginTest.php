<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Plugins\ThreadSeoPlugin\Services\ThreadSeoService;
use App\Plugins\ThreadSeoPlugin\ThreadSeoPlugin;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class ThreadSeoPluginTest extends TestCase
{
    private Connection $connection;
    private ThreadSeoService $service;
    private ThreadSeoPlugin $plugin;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->service = new ThreadSeoService($this->connection);
        $this->plugin = new ThreadSeoPlugin();
        Container::getInstance()->instance(Connection::class, $this->connection);
        Container::getInstance()->instance(ThreadSeoService::class, $this->service);

        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO users (id, username, email, password_hash, created_at, updated_at) VALUES (1, 'author', 'author@test.com', 'hash', datetime('now'), datetime('now'))");
        $pdo->exec("INSERT INTO categories (id, name, slug, created_at, updated_at) VALUES (1, 'General', 'general', datetime('now'), datetime('now'))");
        $pdo->exec("INSERT INTO threads (id, user_id, category_id, title, slug, content, created_at, updated_at) VALUES (15, 1, 1, 'PHP 8.3 Thread', 'php-83-thread', 'Content here', datetime('now'), datetime('now'))");
    }

    public function testThreadSeoPluginLifecycleAndMetadata(): void
    {
        $this->assertSame('thread_seo', $this->plugin->getSlug());
        $this->assertNotEmpty($this->plugin->getName());
        $this->assertNotEmpty($this->plugin->getAuthor());
        $this->assertNotEmpty($this->plugin->getDescription());
        $this->assertCount(2, $this->plugin->getMigrations());

        $container = Container::getInstance();
        $this->plugin->register($container);
        $this->plugin->boot($container);

        $this->assertTrue(ThreadSeoPlugin::isAttached());

        $this->plugin->detach();
        $this->assertFalse(ThreadSeoPlugin::isAttached());
    }

    public function testThreadSeoMetadataCrudAndHeadHook(): void
    {
        $container = Container::getInstance();
        $this->plugin->register($container);
        $this->plugin->boot($container);

        $threadId = 15;
        $this->service->saveSeoForThread($threadId, [
            'meta_title' => 'Custom PHP 8.3 Thread Title',
            'meta_description' => 'Discussion regarding PHP 8.3 features and performance.',
            'meta_keywords' => 'php, php83, backend, forum',
            'canonical_url' => 'https://forum.local/thread/15',
            'og_image' => 'https://forum.local/images/og15.png',
        ]);

        $data = $this->service->getSeoForThread($threadId);
        $this->assertNotNull($data);
        $this->assertSame('Custom PHP 8.3 Thread Title', $data['meta_title']);
        $this->assertSame('https://forum.local/thread/15', $data['canonical_url']);

        $headOutput = ThemeHookEngine::getInstance()->renderHook('thread_head_seo', ['id' => $threadId]);
        $this->assertStringContainsString('Custom PHP 8.3 Thread Title', $headOutput);
        $this->assertStringContainsString('Discussion regarding PHP 8.3 features', $headOutput);
        $this->assertStringContainsString('https://forum.local/images/og15.png', $headOutput);

        $formOutput = ThemeHookEngine::getInstance()->renderHook('thread_form_seo', [$threadId]);
        $this->assertStringContainsString('Custom PHP 8.3 Thread Title', $formOutput);

        $this->plugin->detach();
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('thread_head_seo', ['id' => $threadId]));
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('thread_form_seo', [$threadId]));
    }

    public function testAutomaticSeoGenerationAndSleekFormFields(): void
    {
        $title = 'Performans Odaklı Modern Forum Mimarisi ve Önbellekleme';
        $content = '<p>Modern forum sistemlerinde performans optimizasyonu için önbellekleme mimarisi kritik önem taşır. Performans artışı sağlamak adına sorgu önbellekleme ve forum veritabanı indeksleme teknikleri düzenli uygulanmalıdır.</p>';

        $payload = ThreadSeoService::resolveSeoPayload($title, $content, []);
        $this->assertSame($title, $payload['meta_title']);
        $this->assertLessThanOrEqual(160, mb_strlen($payload['meta_description']));
        $this->assertStringNotContainsString('<p>', $payload['meta_description']);
        $this->assertStringContainsString('performans', $payload['meta_keywords']);
        $this->assertStringContainsString('forum', $payload['meta_keywords']);
        $this->assertStringContainsString('önbellekleme', $payload['meta_keywords']);

        $formHtml = $this->service->renderFormFields(null);
        $this->assertStringContainsString('id="inputSeoMetaTitle"', $formHtml);
        $this->assertStringContainsString('id="inputSeoMetaDesc"', $formHtml);
        $this->assertStringContainsString('id="inputSeoMetaKeywords"', $formHtml);
        $this->assertStringContainsString('data-seo-auto="true"', $formHtml);
        $this->assertStringContainsString('thread-composer__seo-card', $formHtml);
        $this->assertStringContainsString('input-icon-wrapper', $formHtml);
    }
}
