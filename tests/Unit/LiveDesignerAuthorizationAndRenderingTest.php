<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Shell\ForumShell;
use PHPUnit\Framework\TestCase;

final class LiveDesignerAuthorizationAndRenderingTest extends TestCase
{
    private array $savedSession;
    private array $savedGet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->savedSession = $_SESSION ?? [];
        $this->savedGet = $_GET ?? [];
    }

    protected function tearDown(): void
    {
        $_SESSION = $this->savedSession;
        $_GET = $this->savedGet;
        parent::tearDown();
    }

    public function testGuestCannotCustomize(): void
    {
        $_SESSION = [];
        $shell = new ForumShell();

        self::assertFalse($shell->canCustomize(0, 0));
        self::assertFalse($shell->canCustomize(null, null));
    }

    public function testAdminCanCustomizeThroughSessionFlags(): void
    {
        $_SESSION = [
            'user_id' => 42,
            'is_admin' => true,
        ];

        $shell = new ForumShell();
        self::assertTrue($shell->canCustomize());
        self::assertTrue($shell->canPublish());
        self::assertTrue($shell->canEditCategory());
    }

    public function testAdminCanCustomizeThroughRoleAdminString(): void
    {
        $_SESSION = [
            'user_id' => 10,
            'role' => 'admin',
        ];

        $shell = new ForumShell();
        self::assertTrue($shell->canCustomize());
        self::assertTrue($shell->canPublish());
        self::assertTrue($shell->canEditCategory());
    }

    public function testAdminCanCustomizeThroughRoleIdOne(): void
    {
        $_SESSION = [
            'user_id' => 1,
            'role_id' => 1,
        ];

        $shell = new ForumShell();
        self::assertTrue($shell->canCustomize());
        self::assertTrue($shell->canPublish());
        self::assertTrue($shell->canEditCategory());
    }

    public function testPartialDoesNotRenderForUnauthorizedGuest(): void
    {
        $_SESSION = [];
        $contextData = ['tenant_id' => 'default'];

        ob_start();
        \App\Core\FileLoader::include('theme.default.live_designer', get_defined_vars());
        $output = (string)ob_get_clean();

        self::assertStringNotContainsString('id="live-designer-toggle"', $output);
        self::assertStringNotContainsString('id="live-designer-panel"', $output);
        self::assertSame('', trim($output));
    }

    public function testPartialRendersForAuthorizedAdminWithLocalizedLabel(): void
    {
        $_SESSION = [
            'user_id' => 1,
            'is_admin' => true,
            'role_id' => 1,
            'locale' => 'tr',
        ];
        $_GET['lang'] = 'tr';
        $contextData = ['tenant_id' => 'default'];

        ob_start();
        \App\Core\FileLoader::include('theme.default.live_designer', get_defined_vars());
        $output = (string)ob_get_clean();

        self::assertStringContainsString('id="live-designer-toggle"', $output);
        self::assertStringContainsString('class="live-designer-toggle"', $output);
        self::assertStringContainsString('id="live-designer-panel"', $output);
        self::assertStringContainsString('Sayfa Düzenleyicisini Aç', $output);
    }

    public function testPartialRendersEnglishLabelWhenLocaleIsEn(): void
    {
        $_SESSION = [
            'user_id' => 1,
            'is_admin' => true,
            'role_id' => 1,
            'locale' => 'en',
        ];
        $_GET['lang'] = 'en';
        $contextData = ['tenant_id' => 'default'];

        ob_start();
        \App\Core\FileLoader::include('theme.default.live_designer', get_defined_vars());
        $output = (string)ob_get_clean();

        self::assertStringContainsString('id="live-designer-toggle"', $output);
        self::assertStringContainsString('Open Page Designer', $output);
    }

    public function testPartialRendersStatusCardsDirectlyInPanes(): void
    {
        $_SESSION = [
            'user_id' => 1,
            'is_admin' => true,
            'role_id' => 1,
            'locale' => 'tr',
        ];
        $_GET['lang'] = 'tr';
        $contextData = ['tenant_id' => 'default'];

        ob_start();
        \App\Core\FileLoader::include('theme.default.live_designer', get_defined_vars());
        $output = (string)ob_get_clean();

        self::assertStringContainsString('id="designer-save-status"', $output);
        self::assertStringContainsString('designer-status-badge', $output);
        self::assertStringContainsString('status-card', $output);
        self::assertStringContainsString('status-card--info', $output);
        self::assertStringContainsString('status-card--neutral', $output);
    }
}
