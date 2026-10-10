<?php

declare(strict_types=1);

namespace Tests\Unit\Controllers;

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
    public function testRendersOgImageForThread(): void
    {
        $thread = new Thread();
        $thread->id = 1;
        $thread->title = 'Test Thread OpenGraph';
        $thread->category_id = 2;
        $thread->user_id = 3;
        $thread->replies_count = 15;
        $thread->views_count = 250;

        $category = new Category();
        $category->id = 2;
        $category->name = 'General Discussion';
        $category->color = '#3b82f6';

        $user = new User();
        $user->id = 3;
        $user->username = 'tester';

        $threads = $this->createMock(ThreadRepositoryInterface::class);
        $threads->method('find')->with(1)->willReturn($thread);

        $categories = $this->createMock(CategoryRepositoryInterface::class);
        $categories->method('find')->with(2)->willReturn($category);

        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('find')->with(3)->willReturn($user);

        $controller = new DynamicOgImageController($threads, $categories, $users);
        $request = (new Psr7Request('GET', '/api/threads/1/og-image', []))->withAttribute('id', 1);

        $response = $controller->thread($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('image/svg+xml', $response->getHeaderLine('Content-Type'));
        $body = (string)$response->getBody();
        $this->assertStringContainsString('Test Thread OpenGraph', $body);
        $this->assertStringContainsString('General Discussion', $body);
        $this->assertStringContainsString('tester', $body);
    }
}
