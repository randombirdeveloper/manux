<?php

declare(strict_types=1);

if (!defined('PHPUNIT_RUNNING')) {
    define('PHPUNIT_RUNNING', true);
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/helpers.php';

echo "\n==================================================\n";
echo "   MANUX TEST RUNNER\n";
echo "==================================================\n\n";

$testFiles = array_merge(
    glob(__DIR__ . '/Unit/*Test.php') ?: [],
    glob(__DIR__ . '/Feature/*Test.php') ?: [],
    glob(__DIR__ . '/Integration/*Test.php') ?: []
);

$totalTests = 0;
$totalAssertions = 0;
$passed = 0;
$failed = 0;
$failures = [];

foreach ($testFiles as $file) {
    require_once $file;

    $subDir = basename(dirname($file));
    $className = "Tests\\{$subDir}\\" . basename($file, '.php');

    if (!class_exists($className)) {
        continue;
    }

    $reflection = new ReflectionClass($className);
    if ($reflection->isInterface() || $reflection->isAbstract() || !$reflection->isInstantiable()) {
        continue;
    }
    $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);

    foreach ($methods as $method) {
        if (!str_starts_with($method->getName(), 'test')) {
            continue;
        }

        $totalTests++;
        $testName = "{$className}::{$method->getName()}";

        $instance = $reflection->newInstanceWithoutConstructor();

        // Run setUp if present
        if ($reflection->hasMethod('setUp')) {
            $setUp = $reflection->getMethod('setUp');
            $setUp->setAccessible(true);
            $setUp->invoke($instance);
        }

        try {
            $expectedException = null;

            try {
                $method->invoke($instance);
                $expectedException = method_exists($instance, 'getExpectedException') ? $instance->getExpectedException() : null;

                if ($expectedException !== null) {
                    throw new AssertionError("Expected exception {$expectedException} was not thrown.");
                }
            } catch (\Throwable $e) {
                $expectedException = method_exists($instance, 'getExpectedException') ? $instance->getExpectedException() : null;

                if ($expectedException !== null && $e instanceof $expectedException) {
                    // Exception was expected and matched!
                } else {
                    throw $e;
                }
            }

            echo "[ PASS ] {$testName}\n";
            $passed++;
        } catch (\Throwable $e) {
            echo "[ FAIL ] {$testName}\n";
            echo "         -> Error: {$e->getMessage()}\n";
            $failed++;
            $failures[] = [
                'test' => $testName,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ];
        }
    }
}

echo "\n--------------------------------------------------\n";
echo "Test Results: {$passed} Passed, {$failed} Failed (Total: {$totalTests})\n";
echo "--------------------------------------------------\n\n";

if ($failed > 0) {
    echo "Failures detail:\n";
    foreach ($failures as $idx => $fail) {
        echo ($idx + 1) . ") {$fail['test']}\n";
        echo "   {$fail['message']} at {$fail['file']}:{$fail['line']}\n\n";
    }
    exit(1);
}

exit(0);
