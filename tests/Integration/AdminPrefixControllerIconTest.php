<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Http\Controllers\Admin\AdminPrefixController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

final class AdminPrefixControllerIconTest extends TestCase
{
    public function testAddFormRendersIconSelectDropdown(): void
    {
        $controller = app(AdminPrefixController::class);
        $request = new Psr7Request('GET', route_path('admin.prefixes.add'));
        $response = $controller->add($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('select', $body);
        $this->assertStringContainsString("name='icon'", $body);
        $this->assertStringContainsString('fa-tag', $body);
        $this->assertStringContainsString('fa-star', $body);
    }
}
