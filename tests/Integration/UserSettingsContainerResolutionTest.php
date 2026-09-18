<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Http\Controllers\Web\UserSettingsWebController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

final class UserSettingsContainerResolutionTest extends TestCase
{
    public function testContainerCanResolveUserSettingsWebController(): void
    {
        $container = Container::getInstance();
        $controller = $container->get(UserSettingsWebController::class);
        self::assertInstanceOf(UserSettingsWebController::class, $controller);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
        $_SESSION['user_id'] = 1;

        $request = new Psr7Request('GET', '/user/settings/general');
        $response = $controller->general($request);
        self::assertSame(200, $response->getStatusCode());

        $resApp = $controller->appearance($request);
        self::assertSame(200, $resApp->getStatusCode());

        $resSec = $controller->security($request);
        self::assertSame(200, $resSec->getStatusCode());

        $resPriv = $controller->privacy($request);
        self::assertSame(200, $resPriv->getStatusCode());

        $resPref = $controller->preferences($request);
        self::assertSame(200, $resPref->getStatusCode());

        $resFriends = $controller->friends($request);
        self::assertSame(200, $resFriends->getStatusCode());
    }

    public function testProfilePageRendersThreadsAndPostsWithAvatars(): void
    {
        $container = Container::getInstance();
        $view = $container->get(\App\View\TemplateEngine::class);

        $user = new \App\Domain\Entities\User([
            'id' => 1,
            'username' => 'testuser',
            'avatar' => 'uploads/users/avatars/avatar_1.png',
            'role_id' => 1,
        ]);

        $threads = [
            [
                'id' => 10,
                'title' => 'Test Thread Title',
                'reply_count' => 3,
                'views' => 45,
                'created_at' => '2026-09-01 12:00:00',
                'author_avatar' => 'uploads/users/avatars/avatar_1.png',
            ],
        ];

        $posts = [
            [
                'id' => 20,
                'thread_id' => 10,
                'content' => 'This is a sample post message on profile.',
                'created_at' => '2026-09-01 13:00:00',
                'author_avatar' => 'uploads/users/avatars/avatar_1.png',
            ],
        ];

        $html = $view->render('user/profile', [
            'user' => $user,
            'threads' => $threads,
            'posts' => $posts,
            'followers' => [],
            'followerCount' => 0,
            'followingCount' => 0,
            'friends' => [],
            'friendCount' => 0,
            'canViewFriends' => true,
            'canViewBirthday' => true,
            'canSendDm' => false,
            'birthdayFormatted' => '',
            'privacy' => new \App\Domain\Entities\UserPrivacySetting(),
            'isFriend' => false,
            'isFollowing' => false,
            'outgoingRequest' => null,
            'incomingRequest' => null,
            'visitors' => [],
            'visitorCount' => 0,
            'showVisitorsTab' => true,
        ], 'layouts/main');

        self::assertStringContainsString('profile-thread-item__avatar', $html);
        self::assertStringContainsString('profile-item-avatar', $html);
    }
}
