<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class UnitTestIsolationTest extends TestCase
{
    public function testUnitTestsDoNotAccessExternalAdaptersDirectly(): void
    {
        $directory = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../Unit'));
        $forbidden = '/App\\\\Database|PDO|file_(?:get|put)_contents|file_exists|is_file|is_dir|glob\(|scandir|fopen\(|mkdir\(|unlink\(|rename\(|copy\(|exec\(|passthru\(|shell_exec|proc_open|curl_|fsockopen/';
        $violations = [];

        foreach ($directory as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = (string)file_get_contents($file->getPathname());
            if (preg_match($forbidden, $contents) === 1) {
                $violations[] = $file->getFilename();
            }
        }

        self::assertSame([], $violations);
    }
}
