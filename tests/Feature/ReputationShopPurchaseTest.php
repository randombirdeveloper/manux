<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Engagement\Application\Service\ShopService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Web\ShopController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class ReputationShopPurchaseTest extends TestCase
{
    private Connection $connection;
    private ShopService $shopService;
    private ShopController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $em = new EntityManager($this->connection);

        $now = '2026-09-01 00:00:00';
        $em->tableUpsert('users', ['id' => 1, 'username' => 'rich_user', 'email' => 'rich@example.com', 'password_hash' => 'hash', 'reputation' => 100, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('users', ['id' => 2, 'username' => 'poor_user', 'email' => 'poor@example.com', 'password_hash' => 'hash', 'reputation' => 10, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('reputation_shop_items', ['id' => 1, 'name' => 'VIP Badge', 'type' => 'badge', 'cost' => 50, 'config_json' => '{"icon":"star"}', 'is_active' => 1, 'created_at' => $now], ['id']);

        $this->shopService = new ShopService(new \App\Modules\Engagement\Infrastructure\Persistence\DatabaseShopRepository($this->connection));

        $view = new class () extends TemplateEngine {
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
        $request = new Psr7Request('POST', route_path('shop.purchase', ['id' => 1]));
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
        $request = new Psr7Request('POST', route_path('shop.purchase', ['id' => 1]));
        $response = $this->controller->purchase($request, ['id' => 1]);

        self::assertSame(422, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertFalse($body['success']);
    }
}
