<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class WebCqrsBoundaryTest extends TestCase
{
    public function testThreadWebControllerUsesStrictDependenciesAndCommandsForWrites(): void
    {
        $source = (string)file_get_contents(__DIR__ . '/../../app/Http/Controllers/Web/ThreadWebController.php');

        $this->assertStringNotContainsString('app(', $source);
        $this->assertStringNotContainsString('->persist(', $source);
        $this->assertStringNotContainsString('->flush(', $source);
        $this->assertStringNotContainsString('->save(', $source);
        $this->assertStringContainsString('CreateThreadCommand', $source);
        $this->assertStringContainsString('CreatePostCommand', $source);
        $this->assertStringContainsString('UpdateThreadCommand', $source);
        $this->assertStringContainsString('RecordThreadViewCommand', $source);
    }

    public function testAuthWebControllerUsesCommandsAndSessionPort(): void
    {
        $source = (string)file_get_contents(__DIR__ . '/../../app/Http/Controllers/Web/AuthWebController.php');

        $this->assertStringNotContainsString('app(', $source);
        $this->assertStringNotContainsString('EntityStoreInterface', $source);
        $this->assertStringContainsString('LoginUserCommand', $source);
        $this->assertStringContainsString('RegisterUserCommand', $source);
        $this->assertStringContainsString('SessionAuthenticatorInterface', $source);
    }
}
