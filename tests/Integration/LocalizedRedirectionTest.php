<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Routing\RouteCatalog;
use App\Http\RedirectResponse;
use App\Http\Responders\AdminResponder;
use PHPUnit\Framework\TestCase;

final class LocalizedRedirectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        RouteCatalog::getDefaultInstance()->reset();
    }

    public function testAdminPathAliasResolvesToAdminDashboard(): void
    {
        $catalog = RouteCatalog::getDefaultInstance();
        self::assertTrue($catalog->has('admin.path'));
        self::assertTrue($catalog->has('admin.home'));
        self::assertTrue($catalog->has('admin'));
        self::assertTrue($catalog->has('home'));
        self::assertTrue($catalog->has('login.path'));

        self::assertSame(route('admin.dashboard'), route('admin.path'));
        self::assertSame(route('admin.dashboard'), route('admin.home'));
        self::assertSame(route('admin.dashboard'), route('admin'));
        self::assertSame(route('forum.index'), route('home'));
        self::assertSame(route('login'), route('login.path'));
    }

    public function testAdminUrlHelperResolvesRouteKeys(): void
    {
        self::assertSame(route('admin.dashboard'), admin_url());
        self::assertSame(route('admin.dashboard'), admin_url(''));
        self::assertSame(route('forum.index'), admin_url('forum.index'));
        self::assertSame(route('admin.login'), admin_url('login'));
        self::assertSame(route('admin.login'), admin_url('admin.login'));
    }

    public function testAdminLoginResolvesToLocalizedUrls(): void
    {
        $trUrl = route('admin.login', [], 'tr');
        $enUrl = route('admin.login', [], 'en');
        $deUrl = route('admin.login', [], 'de');

        self::assertStringContainsString(route_path('admin.login.post', [], 'tr'), $trUrl);
        self::assertStringContainsString(route_path('admin.login.post'), $enUrl);
        self::assertStringContainsString(route_path('admin.login.post', [], 'de'), $deUrl);
    }

    public function testRedirectHelperProducesRedirectResponse(): void
    {
        $trRedirect = redirect('admin.login', [], 302, 'tr');
        self::assertInstanceOf(RedirectResponse::class, $trRedirect);
        self::assertSame(302, $trRedirect->getStatusCode());
        self::assertStringContainsString(route_path('admin.login.post', [], 'tr'), $trRedirect->getTargetUrl());

        $enRedirect = redirect('admin.login', [], 302, 'en');
        self::assertStringContainsString(route_path('admin.login.post'), $enRedirect->getTargetUrl());

        $pathRedirect = redirect('admin.path');
        self::assertSame(route('admin.dashboard'), $pathRedirect->getTargetUrl());

        $customRedirect = redirect('/my-custom-path');
        self::assertStringContainsString('/my-custom-path', $customRedirect->getTargetUrl());
    }

    public function testRedirectRouteHelper(): void
    {
        $resp = redirect_route('admin.dashboard');
        self::assertInstanceOf(RedirectResponse::class, $resp);
        self::assertSame(302, $resp->getStatusCode());
        self::assertSame(route('admin.dashboard'), $resp->getTargetUrl());
    }

    public function testAdminResponderSupportsRouteKeys(): void
    {
        $responder = new AdminResponder();
        $resp = $responder->redirect('admin.topics');
        self::assertSame(302, $resp->getStatusCode());
        self::assertSame(route('admin.topics'), $resp->getHeaderLine('Location'));

        $respRoute = $responder->redirectRoute('admin.dashboard');
        self::assertSame(302, $respRoute->getStatusCode());
        self::assertSame(route('admin.dashboard'), $respRoute->getHeaderLine('Location'));
    }
}
