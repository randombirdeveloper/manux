<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Modules\Migration\Application\Service\LegacyRedirectResolver;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class LegacyRedirectResolverTest extends TestCase
{
    public function testMyBbRedirects(): void
    {
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $idMapper->method('findTargetId')->willReturnCallback(function ($runUuid, $type, $srcId) {
            return match ($type) {
                'thread' => '25',
                'category' => '5',
                'user' => '2',
                'attachment' => '99',
                default => null,
            };
        });

        $resolver = new LegacyRedirectResolver($idMapper);

        $this->assertSame('/threads/25', $resolver->resolveRedirect('https://forum.com/showthread.php?tid=10', 'run-1', 'mybb'));
        $this->assertSame('/categories/5', $resolver->resolveRedirect('https://forum.com/forumdisplay.php?fid=2', 'run-1', 'mybb'));
        $this->assertSame('/users/2', $resolver->resolveRedirect('https://forum.com/member.php?uid=1', 'run-1', 'mybb'));
    }

    public function testXenForoRedirects(): void
    {
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $idMapper->method('findTargetId')->willReturn('77');

        $resolver = new LegacyRedirectResolver($idMapper);

        $this->assertSame('/threads/77', $resolver->resolveRedirect('https://forum.com/threads/welcome-post.10/', 'run-1', 'xenforo'));
        $this->assertSame('/categories/77', $resolver->resolveRedirect('https://forum.com/forums/general-chat.3/', 'run-1', 'xenforo'));
    }

    public function testVBulletinRedirects(): void
    {
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $idMapper->method('findTargetId')->willReturn('55');

        $resolver = new LegacyRedirectResolver($idMapper);

        $this->assertSame('/threads/55', $resolver->resolveRedirect('https://forum.com/showthread.php?t=12', 'run-1', 'vbulletin34'));
        $this->assertSame('/threads/55', $resolver->resolveRedirect('https://forum.com/node/12', 'run-1', 'vbulletin56'));
    }
}
