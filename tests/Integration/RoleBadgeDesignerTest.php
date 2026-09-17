<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Domain\Entities\Role;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

final class RoleBadgeDesignerTest extends TestCase
{
    public function testStoreRoleParsesAdvancedBadgeDesignPayload(): void
    {
        $controller = app(AdminRoleController::class);
        $request = (new Psr7Request('POST', route_path('admin.roles.create')))->withParsedBody([
            'name' => 'Custom Designed Role',
            'description' => 'Test description',
            'badge_text' => 'DESIGNED',
            'badge_bg_color' => '#059669',
            'badge_text_color' => '#ffffff',
            'badge_border_color' => '#34d399',
            'badge_border_radius' => 16,
            'badge_border_width' => 2,
            'badge_icon' => 'fa-crown',
            'badge_watermark' => 'OFFICIAL',
            'badge_watermark_opacity' => 0.4,
            'badge_effect' => 'glow',
        ]);

        $response = $controller->store($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testRoleEntityExtractsBadgeDesignData(): void
    {
        $role = new Role();
        $role->name = 'Test VIP';
        $role->badge = (string)json_encode([
            'text' => 'VIP PRO',
            'bg_color' => '#d97706',
            'text_color' => '#ffffff',
            'border_color' => '#fcd34d',
            'border_width' => 1,
            'border_radius' => 9999,
            'icon' => 'fa-gem',
            'watermark_text' => 'CHAMPION',
            'watermark_opacity' => 0.3,
            'effect' => 'shimmer',
            'css' => 'bg-amber-600 text-white',
        ], JSON_THROW_ON_ERROR);

        $badgeData = $role->getBadgeData();
        $this->assertSame('VIP PRO', $badgeData['text']);
        $this->assertSame('#d97706', $badgeData['bg_color']);
        $this->assertSame('fa-gem', $badgeData['icon']);
        $this->assertSame('CHAMPION', $badgeData['watermark_text']);
        $this->assertStringContainsString('background-color: #d97706', $badgeData['style']);
    }
}
