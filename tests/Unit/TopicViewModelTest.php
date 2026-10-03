<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\ViewModels\TopicViewModel;
use PHPUnit\Framework\TestCase;

final class TopicViewModelTest extends TestCase
{
    public function testViewModelInstantiationAndSerialization(): void
    {
        $vm = TopicViewModel::fromArray([
            'id' => 42,
            'title' => 'Test Title',
            'slug' => 'test-title',
            'content' => '<p>Hello</p>',
            'username' => 'alice',
            'avatar' => '/avatars/alice.png',
            'created_at' => '2026-10-03',
            'views' => 150,
            'posts_count' => 12,
            'is_solved' => true,
            'tenant_id' => 'tenant_alpha',
        ]);

        self::assertSame(42, $vm->id);
        self::assertSame('Test Title', $vm->title);
        self::assertTrue($vm->isSolved);
        self::assertSame('tenant_alpha', $vm->tenantId);

        $json = json_encode($vm);
        self::assertIsString($json);
        $decoded = json_decode($json, true);
        self::assertSame('alice', $decoded['author_name']);
        self::assertSame(150, $decoded['views_count']);
    }
}
