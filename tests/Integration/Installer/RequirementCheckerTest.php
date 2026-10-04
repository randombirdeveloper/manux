<?php

declare(strict_types=1);

namespace Tests\Integration\Installer;

use App\Installer\Services\RequirementChecker;
use PHPUnit\Framework\TestCase;

final class RequirementCheckerTest extends TestCase
{
    private string $tempBase;
    private RequirementChecker $checker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempBase = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'req_checker_test_' . bin2hex(random_bytes(6));
        @mkdir($this->tempBase, 0755, true);
        $this->checker = new RequirementChecker();
    }

    protected function tearDown(): void
    {
        $this->recursiveDelete($this->tempBase);
        parent::tearDown();
    }

    public function testRequirementCheckStructure(): void
    {
        $result = $this->checker->check($this->tempBase);

        self::assertIsArray($result);
        self::assertArrayHasKey('passed', $result);
        self::assertArrayHasKey('php', $result);
        self::assertArrayHasKey('extensions', $result);
        self::assertArrayHasKey('directories', $result);

        self::assertSame('8.3.0', $result['php']['required']);
        self::assertArrayHasKey('pdo', $result['extensions']);
        self::assertArrayHasKey('mbstring', $result['extensions']);
        self::assertArrayHasKey('json', $result['extensions']);
    }

    private function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = glob($dir . '/*') ?: [];
        foreach ($files as $file) {
            if (is_dir($file)) {
                $this->recursiveDelete($file);
            } else {
                @unlink($file);
            }
        }
        @rmdir($dir);
    }
}
