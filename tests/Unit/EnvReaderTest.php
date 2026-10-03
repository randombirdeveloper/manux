<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Env;
use App\Core\EnvReader;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EnvReaderTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_ENV['TEST_BOOL_VAL'], $_ENV['TEST_STR_VAL'], $_ENV['TEST_INT_VAL']);
        parent::tearDown();
    }

    public function testBooleanEvaluation(): void
    {
        $reader = new EnvReader();

        $_ENV['TEST_BOOL_VAL'] = 'false';
        self::assertFalse($reader->bool('TEST_BOOL_VAL', true));
        self::assertFalse(Env::bool('TEST_BOOL_VAL', true));

        $_ENV['TEST_BOOL_VAL'] = '0';
        self::assertFalse($reader->bool('TEST_BOOL_VAL', true));

        $_ENV['TEST_BOOL_VAL'] = 'no';
        self::assertFalse($reader->bool('TEST_BOOL_VAL', true));

        $_ENV['TEST_BOOL_VAL'] = 'off';
        self::assertFalse($reader->bool('TEST_BOOL_VAL', true));

        $_ENV['TEST_BOOL_VAL'] = 'true';
        self::assertTrue($reader->bool('TEST_BOOL_VAL', false));
        self::assertTrue(Env::bool('TEST_BOOL_VAL', false));

        $_ENV['TEST_BOOL_VAL'] = '1';
        self::assertTrue($reader->bool('TEST_BOOL_VAL', false));

        $_ENV['TEST_BOOL_VAL'] = 'yes';
        self::assertTrue($reader->bool('TEST_BOOL_VAL', false));

        $_ENV['TEST_BOOL_VAL'] = 'on';
        self::assertTrue($reader->bool('TEST_BOOL_VAL', false));
    }

    public function testRequiredVariablesThrowWhenMissing(): void
    {
        $reader = new EnvReader();

        $this->expectException(RuntimeException::class);
        $reader->requireString('NON_EXISTENT_KEY_12345');
    }
}
