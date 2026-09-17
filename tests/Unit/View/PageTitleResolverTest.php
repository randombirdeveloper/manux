<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\View\PageTitleResolver;
use PHPUnit\Framework\TestCase;

final class PageTitleResolverTest extends TestCase
{
    private PageTitleResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = PageTitleResolver::getInstance();
    }

    public function testFormatTitle(): void
    {
        $formatted = $this->resolver->format('My Topic', 'Community');
        self::assertSame('My Topic | Community', $formatted);
    }

    public function testResolveWithExplicitTitle(): void
    {
        $siteName = $this->resolver->getSiteName();
        $resolved = $this->resolver->resolve('Custom Page');
        self::assertSame('Custom Page | ' . $siteName, $resolved);
    }

    public function testResolveWithThreadContext(): void
    {
        $siteName = $this->resolver->getSiteName();
        $thread = new Thread();
        $thread->title = 'Great Discussion';

        $resolved = $this->resolver->resolve(null, ['thread' => $thread]);
        self::assertSame('Great Discussion | ' . $siteName, $resolved);
    }

    public function testResolveWithCategoryContext(): void
    {
        $siteName = $this->resolver->getSiteName();
        $cat = new Category();
        $cat->name = 'General';

        $resolved = $this->resolver->resolve(null, ['category' => $cat]);
        self::assertSame('General | ' . $siteName, $resolved);
    }

    public function testResolveWithUserContext(): void
    {
        $siteName = $this->resolver->getSiteName();
        $user = new User();
        $user->username = 'johndoe';

        $resolved = $this->resolver->resolve(null, ['user' => $user]);
        self::assertSame('johndoe | ' . $siteName, $resolved);
    }
}
