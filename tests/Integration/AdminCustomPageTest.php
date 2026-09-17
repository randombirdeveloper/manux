<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController;
use PHPUnit\Framework\TestCase;

class AdminCustomPageTest extends TestCase
{
    private static ?Connection $connection = null;

    public static function setUpBeforeClass(): void
    {
        self::$connection = app(Connection::class);
        $runner = new MigrationRunner(self::$connection);
        $runner->runUp();
    }

    public function testCustomPagesRoutesAndLocalization(): void
    {
        $this->assertNotEmpty(route('admin.custom_pages'));
        $this->assertNotEmpty(route('admin.custom_pages.add'));
        $this->assertNotEmpty(route('admin.custom_pages.store'));

        $tr = new Translator('tr');
        $this->assertSame('Özel Sayfalar', $tr->trans('admin.modules.custom_pages.title'));
        $this->assertSame('Özel Sayfalar', $tr->trans('admin.nav.custom_pages'));

        $controller = new AdminCustomPageController();
        $response = $controller->index(new Psr7Request('GET', route_path('admin.custom_pages.store')));

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('Custom Pages', $body);
    }
}
