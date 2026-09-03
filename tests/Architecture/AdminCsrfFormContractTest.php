<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class AdminCsrfFormContractTest extends TestCase
{
    public function testAllAdminMutationFormsContainCsrfField(): void
    {
        $violations = [];
        $adminThemeDir = dirname(__DIR__, 2) . '/themes/default/admin';
        self::assertDirectoryExists($adminThemeDir);

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($adminThemeDir));
        foreach ($iterator as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $contents = (string)file_get_contents($file->getPathname());
            
            preg_match_all('/<form\b[^>]*>/i', $contents, $formMatches);
            foreach ($formMatches[0] as $formTag) {
                if (preg_match('/method=["\'](?:POST|PUT|PATCH|DELETE)["\']/i', $formTag) === 1) {
                    
                    if (preg_match('/csrf_field\s*\(|CsrfMiddleware::getField\s*\(|name=["\']_token["\']/i', $contents) !== 1) {
                        $violations[] = $file->getPathname();
                    }
                }
            }
        }

        self::assertSame([], array_unique($violations), 'All admin mutation forms must contain explicit CSRF token field');
    }
}
