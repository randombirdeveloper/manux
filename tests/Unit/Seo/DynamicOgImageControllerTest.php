<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\DynamicOgImageController;
use App\Http\Psr7Request;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class DynamicOgImageControllerTest extends TestCase
{
    public function testRendersSvgCardForValidThread(): void
    {
        $thread = new Thread();
        $thread->id = 10;
        $thread->title = 'Modern PHP Framework';
        $thread->category_id = 1;
        $thread->user_id = 2;
        $thread->reply_count = 5;
        $thread->views = 120;

        $category = new Category();
        $category->id = 1;
        $category->name = 'General Discussion';
        $category->color = '#3b82f6';

        $user = new User();
        $user->id = 2;
        $user->username = 'şahin';

        $threadRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadRepo->method('find')->with(10)->willReturn($thread);

        $categoryRepo = $this->createMock(CategoryRepositoryInterface::class);
        $categoryRepo->method('find')->with(1)->willReturn($category);

        $userRepo = $this->createMock(UserRepositoryInterface::class);
        $userRepo->method('find')->with(2)->willReturn($user);

        $controller = new DynamicOgImageController($threadRepo, $categoryRepo, $userRepo);
        $request = (new Psr7Request('GET', '/og/thread/10'))->withAttribute('id', 10);
        $response = $controller->thread($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('image/svg+xml; charset=utf-8', $response->getHeaderLine('Content-Type'));
        $body = (string)$response->getBody();
        $this->assertStringContainsString('<svg', $body);
        $this->assertStringContainsString('Modern PHP Framework', $body);
        $this->assertStringContainsString('General Discussion', $body);
        $this->assertStringContainsString('şahin', $body);
        $this->assertStringContainsString('>Ş</text>', $body);
    }

    public function testReturns404WhenThreadNotFound(): void
    {
        $threadRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadRepo->method('find')->willReturn(null);

        $controller = new DynamicOgImageController($threadRepo);
        $request = (new Psr7Request('GET', '/og/thread/999'))->withAttribute('id', 999);
        $response = $controller->thread($request);

        $this->assertSame(404, $response->getStatusCode());
    }
}
