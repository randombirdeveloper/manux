<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Gamification\ShopService;
use App\Database\Connection;
use App\Http\Controllers\Web\ShopController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\View\TemplateEngine;
use PDO;
use PHPUnit\Framework\TestCase;

final class ReputationShopPurchaseTest extends TestCase
{
    private Connection $connection;
    private ShopService $shopService;
    private ShopController $controller;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, reputation INTEGER DEFAULT 0)');
        $pdo->exec('CREATE TABLE reputation_shop_items (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, type TEXT, cost INTEGER, config_json TEXT, is_active INTEGER DEFAULT 1, created_at TEXT)');
        $pdo->exec('CREATE TABLE reputation_purchases (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, item_id INTEGER, cost INTEGER, item_type TEXT, config_json TEXT, expires_at TEXT NULL, purchased_at TEXT)');

        $pdo->exec("INSERT INTO users (id, username, reputation) VALUES (1, 'rich_user', 100), (2, 'poor_user', 10)");
        $pdo->exec("INSERT INTO reputation_shop_items (id, name, type, cost, config_json, is_active, created_at) VALUES (1, 'VIP Badge', 'badge', 50, '{\"icon\":\"star\"}', 1, '2026-09-01 00:00:00')");

        $this->connection = new Connection($pdo);
        $this->shopService = new ShopService(new \App\Modules\Engagement\Infrastructure\Persistence\DatabaseShopRepository($this->connection));

        $view = new class extends TemplateEngine {
            public function __construct()
            {
            }
            public function render(string $view, array $data = [], ?string $layout = null): string
            {
                return '<div>Shop View HTML</div>';
            }
        };

        $translator = new Translator('en');
        $this->controller = new ShopController($this->shopService, $view, $translator);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
    }

    public function testPurchaseDeductsPointsAndRecordsPurchase(): void
    {
        $_SESSION['user_id'] = 1;
        $request = new Psr7Request('POST', '/shop/purchase/1');
        $response = $this->controller->purchase($request, ['id' => 1]);

        self::assertSame(200, $response->getStatusCode());

        $pdo = $this->connection->getPdo();
        $userRep = (int)$pdo->query('SELECT reputation FROM users WHERE id = 1')->fetchColumn();
        self::assertSame(50, $userRep);

        $purchases = $pdo->query('SELECT COUNT(*) FROM reputation_purchases WHERE user_id = 1 AND item_id = 1')->fetchColumn();
        self::assertSame(1, (int)$purchases);
    }

    public function testInsufficientPointsReturns422(): void
    {
        $_SESSION['user_id'] = 2;
        $request = new Psr7Request('POST', '/shop/purchase/1');
        $response = $this->controller->purchase($request, ['id' => 1]);

        self::assertSame(422, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertFalse($body['success']);
    }
}
