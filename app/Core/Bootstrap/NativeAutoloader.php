<?php

declare(strict_types=1);

namespace App\Core\Bootstrap;

use App\Core\FileLoader;
use App\Core\Path;

final class NativeAutoloader
{
    private static bool $registered = false;
    private static string $baseDir = '';
    private static array $prefixes = [];

    public static function register(string $baseDir): void
    {
        self::$baseDir = rtrim($baseDir, '/\\');
        Path::setBasePath(self::$baseDir);

        $vendorAutoload = Path::base('vendor/autoload.php');
        if (file_exists($vendorAutoload)) {
            FileLoader::requireOnce('vendor.autoload');
        }

        self::initializeDefaultPrefixes(self::$baseDir);

        if (!self::$registered) {
            spl_autoload_register(static function (string $class): void {
                self::loadClass($class);
            }, true, false);
            self::$registered = true;
        }

        self::loadRuntimeFiles(self::$baseDir);
    }

    public static function addNamespace(string $prefix, string|array $directories): void
    {
        $normalizedPrefix = trim($prefix, '\\') . '\\';
        $dirs = is_array($directories) ? $directories : [$directories];
        if (!isset(self::$prefixes[$normalizedPrefix])) {
            self::$prefixes[$normalizedPrefix] = [];
        }
        foreach ($dirs as $dir) {
            $normalizedDir = rtrim((string)$dir, '/\\');
            if (!in_array($normalizedDir, self::$prefixes[$normalizedPrefix], true)) {
                self::$prefixes[$normalizedPrefix][] = $normalizedDir;
            }
        }
    }

    public static function resolveClassFile(string $class): ?string
    {
        if (empty(self::$prefixes)) {
            self::initializeDefaultPrefixes(self::$baseDir !== '' ? self::$baseDir : Path::base());
        }

        $normalizedClass = ltrim($class, '\\');

        foreach (self::$prefixes as $prefix => $directories) {
            if (!str_starts_with($normalizedClass, $prefix)) {
                continue;
            }

            $relativeClass = substr($normalizedClass, strlen($prefix));
            $relativePath = str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

            foreach ($directories as $directory) {
                $file = $directory . DIRECTORY_SEPARATOR . $relativePath;
                if (file_exists($file)) {
                    return $file;
                }
            }
        }

        return null;
    }

    public static function loadClass(string $class): bool
    {
        $file = self::resolveClassFile($class);
        if ($file !== null) {
            FileLoader::requireOnce($file);
            return true;
        }

        return false;
    }

    public static function isRegistered(): bool
    {
        return self::$registered;
    }

    public static function getPrefixes(): array
    {
        return self::$prefixes;
    }

    private static function initializeDefaultPrefixes(string $baseDir): void
    {
        $vendorDir = $baseDir . '/vendor';

        $map = [
            'App\\' => [$baseDir . '/app'],
            'Framework\\' => [$baseDir . '/framework/src'],
            'Database\\Seeders\\' => [$baseDir . '/database/seeders'],
            'Marketplace\\' => [$baseDir . '/services/marketplace/src'],
            'Plugins\\' => [$baseDir . '/plugins'],
            'Tests\\' => [$baseDir . '/tests'],
            'Twig\\' => [$vendorDir . '/twig/twig/src'],
            'League\\CommonMark\\' => [$vendorDir . '/league/commonmark/src'],
            'League\\Config\\' => [$vendorDir . '/league/config/src'],
            'League\\Uri\\' => [$vendorDir . '/league/uri', $vendorDir . '/league/uri-interfaces'],
            'Dflydev\\DotAccessData\\' => [$vendorDir . '/dflydev/dot-access-data/src'],
            'Nette\\' => [$vendorDir . '/nette/schema/src', $vendorDir . '/nette/utils/src'],
            'Symfony\\Component\\HtmlSanitizer\\' => [$vendorDir . '/symfony/html-sanitizer'],
            'Symfony\\Component\\Mailer\\' => [$vendorDir . '/symfony/mailer'],
            'Symfony\\Component\\Mime\\' => [$vendorDir . '/symfony/mime'],
            'Symfony\\Component\\String\\' => [$vendorDir . '/symfony/string'],
            'Symfony\\Component\\EventDispatcher\\' => [$vendorDir . '/symfony/event-dispatcher'],
            'Symfony\\Component\\OptionsResolver\\' => [$vendorDir . '/symfony/options-resolver'],
            'Symfony\\Contracts\\Service\\' => [$vendorDir . '/symfony/service-contracts'],
            'Symfony\\Contracts\\EventDispatcher\\' => [$vendorDir . '/symfony/event-dispatcher-contracts'],
            'Symfony\\Polyfill\\Php84\\' => [$vendorDir . '/symfony/polyfill-php84'],
            'Symfony\\Polyfill\\Php81\\' => [$vendorDir . '/symfony/polyfill-php81'],
            'Symfony\\Polyfill\\Php80\\' => [$vendorDir . '/symfony/polyfill-php80'],
            'Symfony\\Polyfill\\Mbstring\\' => [$vendorDir . '/symfony/polyfill-mbstring'],
            'Symfony\\Polyfill\\Intl\\Normalizer\\' => [$vendorDir . '/symfony/polyfill-intl-normalizer'],
            'Symfony\\Polyfill\\Intl\\Idn\\' => [$vendorDir . '/symfony/polyfill-intl-idn'],
            'Symfony\\Polyfill\\Intl\\Grapheme\\' => [$vendorDir . '/symfony/polyfill-intl-grapheme'],
            'Symfony\\Polyfill\\Ctype\\' => [$vendorDir . '/symfony/polyfill-ctype'],
            'Masterminds\\' => [$vendorDir . '/masterminds/html5/src'],
            'Egulias\\EmailValidator\\' => [$vendorDir . '/egulias/email-validator/src'],
            'Doctrine\\Common\\Lexer\\' => [$vendorDir . '/doctrine/lexer/src'],
            'Psr\\SimpleCache\\' => [$vendorDir . '/psr/simple-cache/src'],
            'Psr\\Log\\' => [$vendorDir . '/psr/log/src'],
            'Psr\\Http\\Server\\' => [$vendorDir . '/psr/http-server-middleware/src', $vendorDir . '/psr/http-server-handler/src'],
            'Psr\\Http\\Message\\' => [$vendorDir . '/psr/http-factory/src', $vendorDir . '/psr/http-message/src'],
            'Psr\\Http\\Client\\' => [$vendorDir . '/psr/http-client/src'],
            'Psr\\EventDispatcher\\' => [$vendorDir . '/psr/event-dispatcher/src'],
            'Psr\\Container\\' => [$vendorDir . '/psr/container/src'],
            'Psr\\Cache\\' => [$vendorDir . '/psr/cache/src'],
        ];

        foreach ($map as $prefix => $dirs) {
            self::addNamespace($prefix, $dirs);
        }
    }

    private static function loadRuntimeFiles(string $baseDir): void
    {
        if (class_exists(\Composer\Autoload\ClassLoader::class, false)) {
            if (!function_exists('app')) {
                $helpersFile = $baseDir . '/app/helpers.php';
                if (file_exists($helpersFile)) {
                    FileLoader::requireOnce($helpersFile);
                }
            }
            return;
        }

        $files = [
            $baseDir . '/vendor/symfony/deprecation-contracts/function.php',
            $baseDir . '/vendor/symfony/polyfill-mbstring/bootstrap.php',
            $baseDir . '/vendor/symfony/polyfill-ctype/bootstrap.php',
            $baseDir . '/vendor/symfony/polyfill-intl-normalizer/bootstrap.php',
            $baseDir . '/vendor/symfony/polyfill-intl-idn/bootstrap.php',
            $baseDir . '/vendor/symfony/polyfill-intl-grapheme/bootstrap.php',
            $baseDir . '/vendor/symfony/polyfill-php80/bootstrap.php',
            $baseDir . '/vendor/symfony/polyfill-php81/bootstrap.php',
            $baseDir . '/vendor/symfony/polyfill-php84/bootstrap.php',
            $baseDir . '/vendor/symfony/string/Resources/functions.php',
            $baseDir . '/vendor/twig/twig/src/Resources/core.php',
            $baseDir . '/vendor/twig/twig/src/Resources/debug.php',
            $baseDir . '/vendor/twig/twig/src/Resources/escaper.php',
            $baseDir . '/vendor/twig/twig/src/Resources/string_loader.php',
            $baseDir . '/app/helpers.php',
        ];

        foreach ($files as $file) {
            if (file_exists($file)) {
                FileLoader::requireOnce($file);
            }
        }
    }
}
