<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins;

use App\Database\Connection;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\AnalyticsDashboardPlugin\Controllers\AdminAnalyticsController;
use App\Plugins\AnalyticsDashboardPlugin\Services\AnalyticsDashboardService;
use App\View\TemplateEngine;
use PDO;
use PHPUnit\Framework\TestCase;

final class AnalyticsDashboardIntegrationTest extends TestCase
{
    private PDO $pdo;
    private Connection $connection;
    private AnalyticsDashboardService $service;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, created_at TEXT)');
        $this->pdo->exec('CREATE TABLE threads (id INTEGER PRIMARY KEY, category_id INTEGER, deleted_at TEXT, created_at TEXT)');
        $this->pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, thread_id INTEGER, deleted_at TEXT, created_at TEXT)');
        $this->pdo->exec('CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT)');
        $this->pdo->exec('CREATE TABLE audit_logs (id INTEGER PRIMARY KEY, user_id INTEGER, created_at TEXT)');
        $this->pdo->exec('CREATE TABLE reports (id INTEGER PRIMARY KEY, status TEXT)');
        $this->pdo->exec('CREATE TABLE search_query_logs (id INTEGER PRIMARY KEY, query TEXT, result_count INTEGER)');

        $this->connection = $this->createMock(Connection::class);
        $this->connection->method('getPdo')->willReturn($this->pdo);

        $this->service = new AnalyticsDashboardService(new \App\Plugins\AnalyticsDashboardPlugin\Infrastructure\DatabaseAnalyticsQueryPort($this->connection));
    }

    public function testSnapshotClampsDaysBetween7And90(): void
    {
        $minSnapshot = $this->service->snapshot(3);
        self::assertCount(7, $minSnapshot['traffic']['timeline']);

        $maxSnapshot = $this->service->snapshot(120);
        self::assertCount(90, $maxSnapshot['traffic']['timeline']);

        $defaultSnapshot = $this->service->snapshot(30);
        self::assertCount(30, $defaultSnapshot['traffic']['timeline']);
    }

    public function testSnapshotAggregatesTimelineMetrics(): void
    {
        $today = date('Y-m-d H:i:s');
        $this->pdo->exec("INSERT INTO users (created_at) VALUES ('{$today}')");
        $this->pdo->exec("INSERT INTO threads (category_id, created_at) VALUES (1, '{$today}')");
        $this->pdo->exec("INSERT INTO posts (thread_id, created_at) VALUES (1, '{$today}')");

        $snapshot = $this->service->snapshot(7);
        $timeline = $snapshot['traffic']['timeline'];
        $lastDay = end($timeline);

        self::assertSame(date('Y-m-d'), $lastDay['date']);
        self::assertSame(1, $lastDay['users']);
        self::assertSame(1, $lastDay['threads']);
        self::assertSame(1, $lastDay['posts']);
    }

    public function testDauAndMauCalculation(): void
    {
        $today = date('Y-m-d H:i:s');
        $tenDaysAgo = date('Y-m-d H:i:s', strtotime('-10 days'));

        $this->pdo->exec("INSERT INTO audit_logs (user_id, created_at) VALUES (1, '{$today}')");
        $this->pdo->exec("INSERT INTO audit_logs (user_id, created_at) VALUES (2, '{$today}')");
        $this->pdo->exec("INSERT INTO audit_logs (user_id, created_at) VALUES (1, '{$today}')");
        $this->pdo->exec("INSERT INTO audit_logs (user_id, created_at) VALUES (3, '{$tenDaysAgo}')");

        $snapshot = $this->service->snapshot(30);

        self::assertSame(2, $snapshot['traffic']['dau']);
        self::assertSame(3, $snapshot['traffic']['mau']);
    }

    public function testModerationBreakdown(): void
    {
        $this->pdo->exec("INSERT INTO reports (status) VALUES ('pending')");
        $this->pdo->exec("INSERT INTO reports (status) VALUES ('pending')");
        $this->pdo->exec("INSERT INTO reports (status) VALUES ('resolved')");
        $this->pdo->exec("INSERT INTO reports (status) VALUES ('dismissed')");

        $snapshot = $this->service->snapshot(30);
        $moderation = $snapshot['moderation'];

        self::assertSame(2, $moderation['pending']);
        self::assertSame(1, $moderation['resolved']);
        self::assertSame(1, $moderation['dismissed']);
    }

    public function testSearchOpportunitiesCapturesZeroResultQueries(): void
    {
        $this->pdo->exec("INSERT INTO search_query_logs (query, result_count) VALUES ('php 8.5', 0)");
        $this->pdo->exec("INSERT INTO search_query_logs (query, result_count) VALUES ('php 8.5', 0)");
        $this->pdo->exec("INSERT INTO search_query_logs (query, result_count) VALUES ('cqrs', 0)");
        $this->pdo->exec("INSERT INTO search_query_logs (query, result_count) VALUES ('success query', 5)");

        $snapshot = $this->service->snapshot(30);
        $opportunities = $snapshot['search_opportunities'];

        self::assertCount(2, $opportunities);
        self::assertSame('php 8.5', $opportunities[0]['query']);
        self::assertSame(2, (int)$opportunities[0]['searches']);
        self::assertSame('cqrs', $opportunities[1]['query']);
        self::assertSame(1, (int)$opportunities[1]['searches']);
    }

    public function testCategoryActivityAggregation(): void
    {
        $this->pdo->exec("INSERT INTO categories (id, name) VALUES (1, 'General Discussion')");
        $this->pdo->exec("INSERT INTO threads (id, category_id, deleted_at, created_at) VALUES (1, 1, NULL, datetime('now'))");
        $this->pdo->exec("INSERT INTO posts (id, thread_id, deleted_at, created_at) VALUES (1, 1, NULL, datetime('now'))");
        $this->pdo->exec("INSERT INTO posts (id, thread_id, deleted_at, created_at) VALUES (2, 1, NULL, datetime('now'))");

        $snapshot = $this->service->snapshot(30);
        $categories = $snapshot['categories'];

        self::assertCount(1, $categories);
        self::assertSame('General Discussion', $categories[0]['name']);
        self::assertSame(1, (int)$categories[0]['threads']);
        self::assertSame(2, (int)$categories[0]['posts']);
    }

    public function testAdminAnalyticsControllerDataAndCsvExport(): void
    {
        $responder = new AdminResponder(new TemplateEngine(), new Translator());
        $translator = new Translator();

        $controller = new AdminAnalyticsController($this->service, $responder, $translator);

        $dataRequest = new Psr7Request('GET', '/admin/analytics/data?days=7', ['Host' => 'localhost'], '', '1.1', ['days' => '7']);
        $dataResponse = $controller->data($dataRequest);

        self::assertSame(200, $dataResponse->getStatusCode());
        $payload = json_decode((string)$dataResponse->getBody(), true);
        self::assertTrue($payload['success']);
        self::assertArrayHasKey('traffic', $payload['data']);

        $csvRequest = new Psr7Request('GET', '/admin/analytics/csv?days=7', ['Host' => 'localhost'], '', '1.1', ['days' => '7']);
        $csvResponse = $controller->csv($csvRequest);

        self::assertSame(200, $csvResponse->getStatusCode());
        self::assertSame('text/csv; charset=UTF-8', $csvResponse->getHeaderLine('Content-Type'));
        self::assertStringContainsString('attachment; filename="forum-analytics.csv"', $csvResponse->getHeaderLine('Content-Disposition'));

        $csvContent = (string)$csvResponse->getBody();
        self::assertStringContainsString('date,users,threads,posts', $csvContent);
    }
}
