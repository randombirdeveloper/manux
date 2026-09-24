<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use App\Domain\Entities\User;
use App\Infrastructure\Http\PhpSessionAuthenticator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\View\Components\Forum\HeaderComponent;
use PHPUnit\Framework\TestCase;

final class HeaderAvatarResolutionTest extends TestCase
{
    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testPhpSessionAuthenticatorSetsAndClearsAvatarInSession(): void
    {
        $user = new User();
        $user->id = 7;
        $user->username = 'syrox_tester';
        $user->avatar = 'avatars/syrox_avatar.png';

        $auth = new PhpSessionAuthenticator();
        $auth->authenticate($user);

        $this->assertSame(7, $_SESSION['user_id']);
        $this->assertSame('syrox_tester', $_SESSION['username']);
        $this->assertSame('avatars/syrox_avatar.png', $_SESSION['avatar']);

        $auth->clear();

        $this->assertArrayNotHasKey('user_id', $_SESSION);
        $this->assertArrayNotHasKey('username', $_SESSION);
        $this->assertArrayNotHasKey('avatar', $_SESSION);
    }

    public function testHeaderComponentRendersAvatarImageWhenPresentInSession(): void
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['avatar'] = 'avatars/admin_avatar.png';

        $headerComponent = new HeaderComponent();
        $html = $headerComponent->render();

        $this->assertStringContainsString('user-chip-btn__avatar', $html);
        $this->assertStringContainsString('avatars/admin_avatar.png', $html);
        $this->assertStringNotContainsString('user-chip-btn__avatar-fallback', $html);
    }

    public function testHeaderComponentFallsBackToInitialsWhenNoAvatar(): void
    {
        $_SESSION['user_id'] = 2;
        $_SESSION['username'] = 'admin';
        $_SESSION['avatar'] = '';

        $headerComponent = new HeaderComponent();
        $html = $headerComponent->render();

        $this->assertStringContainsString('user-chip-btn__avatar-fallback', $html);
        $this->assertStringContainsString('AD', $html);
    }

    public function testHeaderComponentLazilyResolvesAvatarFromUserRepositoryWhenMissingFromSession(): void
    {
        $_SESSION['user_id'] = 5;
        $_SESSION['username'] = 'lazy_admin';
        unset($_SESSION['avatar']);

        $user = new User();
        $user->id = 5;
        $user->username = 'lazy_admin';
        $user->avatar = 'avatars/lazy_admin.jpg';

        $mockRepo = $this->createMock(UserRepositoryInterface::class);
        $mockRepo->expects($this->once())
            ->method('find')
            ->with(5)
            ->willReturn($user);

        Container::getInstance()->instance(UserRepositoryInterface::class, $mockRepo);

        $headerComponent = new HeaderComponent();
        $html = $headerComponent->render();

        $this->assertStringContainsString('user-chip-btn__avatar', $html);
        $this->assertStringContainsString('avatars/lazy_admin.jpg', $html);
        $this->assertSame('avatars/lazy_admin.jpg', $_SESSION['avatar']);
    }

    public function testWebAuthHelperGetUserAvatarAndHelperFunction(): void
    {
        $_SESSION['user_id'] = 12;
        unset($_SESSION['avatar']);

        $user = new User();
        $user->id = 12;
        $user->username = 'helper_user';
        $user->avatar = 'preset:erza';

        $mockRepo = $this->createMock(UserRepositoryInterface::class);
        $mockRepo->expects($this->once())
            ->method('find')
            ->with(12)
            ->willReturn($user);

        Container::getInstance()->instance(UserRepositoryInterface::class, $mockRepo);

        $url = current_user_avatar();
        $this->assertSame('/assets/media/avatars/erza.webp', $url);
        $this->assertSame('preset:erza', $_SESSION['avatar']);

        $cachedUrl = current_user_avatar();
        $this->assertSame('/assets/media/avatars/erza.webp', $cachedUrl);
    }

    public function testWebAuthHelperHandlesUserWithNoAvatar(): void
    {
        $_SESSION['user_id'] = 15;
        unset($_SESSION['avatar']);

        $user = new User();
        $user->id = 15;
        $user->username = 'avatarless';
        $user->avatar = null;

        $mockRepo = $this->createMock(UserRepositoryInterface::class);
        $mockRepo->expects($this->once())
            ->method('find')
            ->with(15)
            ->willReturn($user);

        Container::getInstance()->instance(UserRepositoryInterface::class, $mockRepo);

        $url = \App\Http\Helpers\WebAuthHelper::getUserAvatar(15);
        $this->assertSame('', $url);
        $this->assertSame('', $_SESSION['avatar']);
    }

    public function testHeaderNavPartialRendersAvatarImg(): void
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['avatar'] = 'preset:erza';

        ob_start();
        load_partial('header-nav');
        $html = (string)ob_get_clean();

        $this->assertStringContainsString('user-chip-btn__avatar', $html);
        $this->assertStringContainsString('/assets/media/avatars/erza.webp', $html);
        $this->assertStringNotContainsString('user-chip-btn__avatar-fallback', $html);
    }
}

