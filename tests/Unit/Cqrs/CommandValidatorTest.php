<?php

declare(strict_types=1);

namespace Tests\Unit\Cqrs;

use App\Cqrs\Validation\CommandValidator;
use App\Exceptions\ValidationException;
use App\Shared\Application\Bus\CommandInterface;
use PHPUnit\Framework\TestCase;

final class CommandValidatorTest extends TestCase
{
    public function testValidCommandPassesValidation(): void
    {
        $command = new class () implements CommandInterface {
            public string $title = 'Valid Thread Title';
            public string $email = 'user@example.com';
            public int $count = 5;
        };

        $validator = new CommandValidator();
        $validator->validate($command, [
            'title' => 'required|min:3|max:100',
            'email' => 'required|email',
            'count' => 'required|integer|min:1',
        ]);

        $this->addToAssertionCount(1);
    }

    public function testInvalidCommandThrowsValidationException(): void
    {
        $command = new class () implements CommandInterface {
            public string $title = 'ab';
            public string $email = 'not-an-email';
        };

        $validator = new CommandValidator();

        $this->expectException(ValidationException::class);
        $validator->validate($command, [
            'title' => 'required|min:5',
            'email' => 'required|email',
        ]);
    }
}
