<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Console\CommandInterface;
use App\Core\Path;

final class ExtensionMakeCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:make';
    }

    public function getDescription(): string
    {
        return 'Scaffold a new unified extension or theme (v4)';
    }

    public function execute(array $args): int
    {
        $rawName = '';
        $type = 'plugin';
        $preset = 'minimal';

        foreach ($args as $arg) {
            $arg = trim((string)$arg);
            if (str_starts_with($arg, '--type=')) {
                $val = strtolower(substr($arg, 7));
                if (in_array($val, ['plugin', 'theme', 'module'], true)) {
                    $type = $val;
                }
                continue;
            }
            if (str_starts_with($arg, '--preset=')) {
                $val = strtolower(substr($arg, 9));
                if (in_array($val, ['minimal', 'web', 'full'], true)) {
                    $preset = $val;
                }
                continue;
            }
            if ($rawName === '' && !str_starts_with($arg, '-')) {
                $rawName = $arg;
            }
        }

        if ($rawName === '') {
            $out = 'Error: Extension name is required.' . PHP_EOL;
            echo $out;
            return 1;
        }

        $separatedName = (string)preg_replace('/([a-z0-9])([A-Z])/', '$1 $2', $rawName);
        $nameParts = preg_split('/[^a-zA-Z0-9]+/', $separatedName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($nameParts === []) {
            $out = 'Error: Invalid extension name.' . PHP_EOL;
            echo $out;
            return 1;
        }

        $normalizedParts = array_map(static fn (string $part): string => ucfirst(strtolower($part)), $nameParts);
        $studlyName = implode('', $normalizedParts);
        $snakeId = strtolower(implode('_', $nameParts));
        $humanName = implode(' ', $normalizedParts);

        if ($type === 'theme') {
            try {
                $baseDir = (new \App\View\Theme\ThemeScaffolder())->scaffold($snakeId, $humanName);
            } catch (\Throwable $exception) {
                echo __('theme.v5.scaffold_failed', ['message' => $exception->getMessage()]) . PHP_EOL;
                return 1;
            }
            echo __('theme.v5.scaffold_success', ['theme' => $snakeId, 'path' => $baseDir]) . PHP_EOL;
            return 0;
        }

        $baseDir = Path::base('extensions/local/' . $snakeId);
        $namespace = 'Extensions\\Local\\' . $studlyName;

        if (is_dir($baseDir)) {
            echo sprintf('Error: Directory already exists at %s%s', $baseDir, PHP_EOL);
            return 1;
        }

        @mkdir($baseDir, 0755, true);
        @mkdir($baseDir . '/src', 0755, true);
        @mkdir($baseDir . '/resources/lang/en', 0755, true);
        @mkdir($baseDir . '/resources/lang/tr', 0755, true);
        @mkdir($baseDir . '/resources/lang/de', 0755, true);
        @mkdir($baseDir . '/tests', 0755, true);

        $providerClass = $type === 'theme' ? null : $namespace . '\\' . $studlyName . 'Provider';

        $manifest = [
            'id' => $snakeId,
            'name' => $humanName,
            'type' => $type,
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'author' => 'Developer',
            'description' => $humanName . ' extension',
            'activation' => [
                'mode' => 'opt_in',
                'mutable' => true,
            ],
            'dependencies' => [
                'required' => [],
                'optional' => [],
                'conflicts' => [],
            ],
            'requires' => [
                'framework' => '^2.0',
                'php' => '>=8.3',
                'extensions' => [],
                'packages' => [],
            ],
            'autoload' => [
                'psr-4' => [
                    $namespace . '\\' => 'src/',
                ],
            ],
            'capabilities' => ['translations'],
            'resources' => [
                'config' => null,
                'routes' => [],
                'translations' => [
                    ['path' => 'resources/lang', 'namespace' => $snakeId, 'registration' => 'declarative'],
                ],
                'views' => [],
                'assets' => [],
            ],
            'contributions' => [
                'commands' => [],
                'middlewares' => [],
                'listeners' => [],
                'permissions' => [],
                'menus' => [],
                'schedules' => [],
                'slots' => [],
                'healthChecks' => [],
                'seo' => [],
                'sitemaps' => [],
            ],
        ];

        if ($providerClass !== null) {
            $manifest['provider'] = $providerClass;
        }

        if ($type === 'theme') {
            $manifest['theme'] = [
                'slug' => $snakeId,
                'parent' => 'default',
                'supports' => ['dark_mode', 'responsive'],
                'regions' => ['header', 'footer', 'sidebar'],
                'defaults' => [
                    'color_scheme' => 'dark',
                ],
            ];
        }

        if ($preset === 'web' || $preset === 'full') {
            @mkdir($baseDir . '/routes', 0755, true);
            @mkdir($baseDir . '/resources/views', 0755, true);
            @mkdir($baseDir . '/resources/assets/css', 0755, true);
            @mkdir($baseDir . '/resources/assets/js', 0755, true);
            @mkdir($baseDir . '/src/Http', 0755, true);

            $manifest['resources'] = [
                'config' => null,
                'routes' => [
                    ['path' => 'routes/web.php', 'scope' => 'web', 'registration' => 'declarative'],
                ],
                'translations' => [
                    ['path' => 'resources/lang', 'namespace' => $snakeId, 'registration' => 'declarative'],
                ],
                'views' => [
                    ['path' => 'resources/views', 'namespace' => $snakeId, 'registration' => 'declarative'],
                ],
                'assets' => [
                    ['handle' => $snakeId . '.style', 'path' => 'resources/assets/css/style.css', 'type' => 'style', 'scope' => 'route', 'registration' => 'declarative'],
                    ['handle' => $snakeId . '.script', 'path' => 'resources/assets/js/index.js', 'type' => 'script', 'scope' => 'route', 'registration' => 'declarative'],
                ],
            ];
            $manifest['capabilities'] = ['routes', 'translations', 'views', 'assets'];

            file_put_contents(
                $baseDir . '/routes/web.php',
                "<?php\n\ndeclare(strict_types=1);\n\nuse {$namespace}\\Http\\{$studlyName}Controller;\n\nreturn [[\n    'path' => '/extensions/{$snakeId}',\n    'handler' => [{$studlyName}Controller::class, 'index'],\n    'methods' => ['GET'],\n    'name' => '{$snakeId}.index',\n    'scope' => 'web',\n    'auth' => 'public',\n]];\n"
            );

            file_put_contents(
                $baseDir . '/src/Http/' . $studlyName . 'Controller.php',
                "<?php\n\ndeclare(strict_types=1);\n\nnamespace {$namespace}\\Http;\n\nuse App\\Http\\Psr7Response;\nuse App\\Http\\Response;\n\nfinal class {$studlyName}Controller\n{\n    public function index(): Psr7Response\n    {\n        return Response::html((string)view('{$snakeId}::index'));\n    }\n}\n"
            );

            file_put_contents(
                $baseDir . '/resources/views/index.php',
                "<?php\n\ndeclare(strict_types=1);\n\n\\App\\View\\Theme\\StyleLoader::getInstance()->load(['{$snakeId}.style', '{$snakeId}.script']);\n?>\n<div class=\"extension-view\" data-extension=\"{$snakeId}\">\n    <h1><?= sanitize(__('{$snakeId}.title')) ?></h1>\n</div>\n"
            );

            file_put_contents(
                $baseDir . '/resources/assets/css/style.css',
                ".extension-view[data-extension=\"{$snakeId}\"] {\n    display: block;\n}\n"
            );

            file_put_contents(
                $baseDir . '/resources/assets/js/index.js',
                "(() => {\n    'use strict';\n})();\n"
            );
        }

        file_put_contents(
            $baseDir . '/extension.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"
        );

        if ($providerClass !== null) {
            $providerCode = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use Framework\Contracts\Extension\AbstractExtensionProvider;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class {$studlyName}Provider extends AbstractExtensionProvider
{
    public function register(RegistrationContext \$context): void
    {
    }

    public function boot(RuntimeContext \$context): void
    {
    }
}

PHP;
            file_put_contents($baseDir . '/src/' . $studlyName . 'Provider.php', $providerCode);
        }

        file_put_contents(
            $baseDir . '/resources/lang/en/' . $snakeId . '.php',
            "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    'name' => '{$humanName}',\n    'title' => '{$humanName}',\n    'description' => '{$humanName} extension',\n];\n"
        );

        file_put_contents(
            $baseDir . '/resources/lang/tr/' . $snakeId . '.php',
            "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    'name' => '{$humanName}',\n    'title' => '{$humanName}',\n    'description' => '{$humanName} eklentisi',\n];\n"
        );

        file_put_contents(
            $baseDir . '/resources/lang/de/' . $snakeId . '.php',
            "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    'name' => '{$humanName}',\n    'title' => '{$humanName}',\n    'description' => '{$humanName} Erweiterung',\n];\n"
        );

        $manifestRelativePath = $type === 'theme' ? "themes/{$snakeId}/extension.json" : "extensions/local/{$snakeId}/extension.json";
        $testCode = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace}\\Tests;

use PHPUnit\\Framework\\TestCase;

final class {$studlyName}Test extends TestCase
{
    public function testManifestExists(): void
    {
        \$manifestPath = \\App\\Core\\Path::base('{$manifestRelativePath}');
        self::assertFileExists(\$manifestPath);
        \$data = json_decode((string)file_get_contents(\$manifestPath), true);
        self::assertSame('{$snakeId}', \$data['id']);
        self::assertSame('4.0', \$data['contractVersion']);
    }
}

PHP;
        file_put_contents($baseDir . '/tests/' . $studlyName . 'Test.php', $testCode);

        echo sprintf('Extension [%s] scaffolded successfully at %s%s', $snakeId, $baseDir, PHP_EOL);
        return 0;
    }
}
