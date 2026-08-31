<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Http\Controllers\Admin\AdminAnnouncementController;
use App\Http\Controllers\Admin\AdminBadgeController;
use App\Http\Controllers\Admin\AdminPrefixController;
use App\Http\Controllers\Admin\AdminSocialController;
use App\Http\Controllers\Admin\AdminTagController;
use App\Http\Controllers\Admin\AdminWebhookController;
use App\Http\Psr7Request;
use App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController;
use PHPUnit\Framework\TestCase;

final class AdminBulkActionsTest extends TestCase
{
    public function testTagBulkActionRedirectsSuccessfully(): void
    {
        $controller = new AdminTagController();
        $request = (new Psr7Request('POST', '/admin/tags/bulk'))->withParsedBody([
            'bulk_action' => 'deactivate',
            'selected_ids' => [1],
        ]);

        $response = $controller->bulkAction($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testBadgeBulkActionRedirectsSuccessfully(): void
    {
        $controller = new AdminBadgeController();
        $request = (new Psr7Request('POST', '/admin/badges/bulk'))->withParsedBody([
            'bulk_action' => 'deactivate',
            'selected_ids' => [1],
        ]);

        $response = $controller->bulkAction($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testPrefixBulkActionRedirectsSuccessfully(): void
    {
        $controller = new AdminPrefixController();
        $request = (new Psr7Request('POST', '/admin/prefixes/bulk'))->withParsedBody([
            'bulk_action' => 'activate',
            'selected_ids' => [1],
        ]);

        $response = $controller->bulkAction($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testWebhookBulkActionRedirectsSuccessfully(): void
    {
        $controller = new AdminWebhookController();
        $request = (new Psr7Request('POST', '/admin/webhooks/bulk'))->withParsedBody([
            'bulk_action' => 'deactivate',
            'selected_ids' => [1],
        ]);

        $response = $controller->bulkAction($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testAnnouncementBulkActionRedirectsSuccessfully(): void
    {
        $controller = new AdminAnnouncementController();
        $request = (new Psr7Request('POST', '/admin/announcements/bulk'))->withParsedBody([
            'bulk_action' => 'activate',
            'selected_ids' => [1],
        ]);

        $response = $controller->bulkAction($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testSocialBulkActionRedirectsSuccessfully(): void
    {
        $controller = new AdminSocialController();
        $request = (new Psr7Request('POST', '/admin/social/bulk'))->withParsedBody([
            'bulk_action' => 'deactivate',
            'selected_ids' => ['soc_github'],
        ]);

        $response = $controller->bulkAction($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testCustomPageBulkActionRedirectsSuccessfully(): void
    {
        $controller = new AdminCustomPageController();
        $request = (new Psr7Request('POST', '/admin/custom-pages/bulk'))->withParsedBody([
            'bulk_action' => 'activate',
            'selected_ids' => [1],
        ]);

        $response = $controller->bulkAction($request);
        $this->assertSame(302, $response->getStatusCode());
    }
}
