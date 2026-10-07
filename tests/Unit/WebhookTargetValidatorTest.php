<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Webhooks\WebhookTargetValidator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WebhookTargetValidatorTest extends TestCase
{
    public static function rejectedTargets(): array
    {
        return [
            ['http://example.com/hook'],
            ['https://127.0.0.1/hook'],
            ['https://[::1]/hook'],
            ['https://user:password@example.com/hook'],
            ['https://localhost/hook'],
            ['https://service.local/hook'],
        ];
    }

    #[DataProvider('rejectedTargets')]
    public function testValidatorRejectsUnsafeTargets(string $url): void
    {
        $validator = new WebhookTargetValidator(static fn (string $host): array => ['93.184.216.34']);
        $this->expectException(InvalidArgumentException::class);
        $validator->validate($url);
    }

    public function testValidatorReturnsPinnedPublicAddress(): void
    {
        $validator = new WebhookTargetValidator(static fn (string $host): array => ['93.184.216.34']);
        $target = $validator->validate('https://example.com/hook');

        self::assertSame('example.com', $target['host']);
        self::assertSame('93.184.216.34', $target['ip']);
    }

    public function testValidatorRejectsPrivateResolvedAddress(): void
    {
        $validator = new WebhookTargetValidator(static fn (string $host): array => ['10.0.0.8']);
        $this->expectException(InvalidArgumentException::class);
        $validator->validate('https://example.com/hook');
    }
}
