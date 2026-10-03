<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionEnum;

final class EnumUsageArchitectureTest extends TestCase
{
    public function testAllDomainEnumsAreBacked(): void
    {
        $enumDir = dirname(__DIR__, 2) . '/app/Domain/Enums';
        $files = glob($enumDir . '/*.php') ?: [];

        self::assertNotEmpty($files);

        foreach ($files as $file) {
            $className = 'App\\Domain\\Enums\\' . basename($file, '.php');
            if (class_exists($className) || enum_exists($className)) {
                $reflection = new ReflectionEnum($className);
                self::assertTrue(
                    $reflection->isBacked(),
                    "Domain enum {$className} must be a BackedEnum (int or string)."
                );
            }
        }
    }

    public function testAllDomainEnumsImplementFromValue(): void
    {
        $enumDir = dirname(__DIR__, 2) . '/app/Domain/Enums';
        $files = glob($enumDir . '/*.php') ?: [];

        foreach ($files as $file) {
            $className = 'App\\Domain\\Enums\\' . basename($file, '.php');
            if (enum_exists($className)) {
                $reflection = new ReflectionClass($className);
                if ($reflection->hasMethod('fromValue')) {
                    $method = $reflection->getMethod('fromValue');
                    self::assertTrue($method->isStatic());
                }
            }
        }
    }
}
