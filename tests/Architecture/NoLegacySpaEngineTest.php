<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class NoLegacySpaEngineTest extends TestCase
{
    private const SCAN_ROOTS = ['app', 'themes', 'resources/assets/js'];
    private const EXTENSIONS = ['php', 'js', 'twig', 'json'];
    private const FORBIDDEN = '/spa_navigation_engine|spa_scripts|X-SPA-Transition|(?<!admin-)spa-navigation\.js|turbo-drive|data-spa-engine/';

    public function testLegacySpaEngineVocabularyIsAbsent(): void
    {
        $violations = [];
        $base = dirname(__DIR__, 2);

        foreach (self::SCAN_ROOTS as $root) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base . '/' . $root, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file->isFile() || !in_array(strtolower($file->getExtension()), self::EXTENSIONS, true)) {
                    continue;
                }
                if (preg_match(self::FORBIDDEN, (string)file_get_contents($file->getPathname()), $match) === 1) {
                    $violations[] = $file->getPathname() . ' => ' . $match[0];
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testLegacyEngineScriptIsNotShipped(): void
    {
        $base = dirname(__DIR__, 2);

        self::assertFileDoesNotExist($base . '/resources/assets/js/spa-navigation.js');
        self::assertFileDoesNotExist($base . '/public/assets/js/spa-navigation.js');
    }
}

