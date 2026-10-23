<?php

declare(strict_types=1);

namespace App\Core\Extension;

use App\Core\Path;
use RuntimeException;

final class PluginScaffolder
{
    public function __construct(private readonly ?string $extensionsPath = null)
    {
    }

    public function scaffold(string $snakeId, string $studlyName, string $humanName, string $preset = 'minimal', string $type = 'plugin'): string
    {
        $baseDir = rtrim($this->extensionsPath ?? Path::base('extensions/local'), '/\\') . DIRECTORY_SEPARATOR . $snakeId;
        if (is_dir($baseDir)) {
            throw new RuntimeException(__('cli.extension_make_dir_exists', ['path' => $baseDir]));
        }

        $namespace = 'Extensions\\Local\\' . $studlyName;
        $directories = [
            'src',
            'resources/lang/en',
            'resources/lang/tr',
            'resources/lang/de',
            'resources/lang/universal',
            'tests',
        ];
        if ($preset === 'web' || $preset === 'full') {
            $directories = array_merge($directories, [
                'routes',
                'resources/views',
                'resources/assets/css',
                'resources/assets/js',
                'src/Http',
                'src/Http/Api',
            ]);
        }

        foreach ($directories as $directory) {
            $path = $baseDir . DIRECTORY_SEPARATOR . $directory;
            if (!mkdir($path, 0755, true) && !is_dir($path)) {
                throw new RuntimeException(__('theme.v5.scaffold_write_failed', ['path' => $path]));
            }
        }

        $manifest = $this->manifest($snakeId, $studlyName, $humanName, $namespace, $preset, $type);
        $this->writeJson($baseDir . '/extension.json', $manifest);
        $this->write($baseDir . '/src/' . $studlyName . 'Provider.php', $this->providerCode($namespace, $studlyName));
        $this->write($baseDir . '/resources/lang/en/' . $snakeId . '.php', $this->translationFile($humanName, $humanName . ' extension'));
        $this->write($baseDir . '/resources/lang/tr/' . $snakeId . '.php', $this->translationFile($humanName, $humanName . ' eklentisi'));
        $this->write($baseDir . '/resources/lang/de/' . $snakeId . '.php', $this->translationFile($humanName, $humanName . ' Erweiterung'));
        $this->write($baseDir . '/resources/lang/en/routes.php', $this->routeTranslationFile($snakeId));
        $this->write($baseDir . '/resources/lang/tr/routes.php', $this->routeTranslationFile($snakeId));
        $this->write($baseDir . '/resources/lang/de/routes.php', $this->routeTranslationFile($snakeId));
        $this->write($baseDir . '/resources/lang/universal/endpoints.php', $this->universalEndpointsFile($snakeId));

        if ($preset === 'web' || $preset === 'full') {
            $this->write($baseDir . '/routes/web.php', $this->webRoutesCode($namespace, $studlyName, $snakeId));
            $this->write($baseDir . '/routes/api.php', $this->apiRoutesCode($namespace, $studlyName, $snakeId));
            $this->write($baseDir . '/src/Http/' . $studlyName . 'Controller.php', $this->controllerCode($namespace, $studlyName, $snakeId));
            $this->write($baseDir . '/src/Http/Api/' . $studlyName . 'ApiController.php', $this->apiControllerCode($namespace, $studlyName, $snakeId));
            $this->write($baseDir . '/resources/views/index.twig', $this->twigTemplateCode($snakeId));
            $this->write($baseDir . '/resources/assets/css/style.css', $this->stylesheetCode($snakeId));
            $this->write($baseDir . '/resources/assets/js/index.js', "(() => {\n    'use strict';\n})();\n");
        }

        $this->write($baseDir . '/tests/' . $studlyName . 'Test.php', $this->testCode($namespace, $studlyName, $snakeId));
        return $baseDir;
    }

    private function manifest(string $snakeId, string $studlyName, string $humanName, string $namespace, string $preset, string $type): array
    {
        $hasWeb = $preset === 'web' || $preset === 'full';
        return [
            'id' => $snakeId,
            'name' => $humanName,
            'type' => $type,
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'author' => 'Developer',
            'description' => $humanName . ' extension',
            'provider' => $namespace . '\\' . $studlyName . 'Provider',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => [], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => [$namespace . '\\' => 'src/']],
            'capabilities' => $hasWeb ? ['routes', 'translations', 'views', 'assets'] : ['translations'],
            'resources' => [
                'config' => null,
                'routes' => $hasWeb ? [
                    ['path' => 'routes/web.php', 'scope' => 'web', 'registration' => 'declarative'],
                    ['path' => 'routes/api.php', 'scope' => 'api', 'registration' => 'declarative'],
                ] : [],
                'translations' => [
                    ['path' => 'resources/lang', 'namespace' => $snakeId, 'locale' => '*', 'registration' => 'declarative'],
                ],
                'views' => $hasWeb ? [
                    ['path' => 'resources/views', 'namespace' => $snakeId, 'registration' => 'declarative'],
                ] : [],
                'assets' => $hasWeb ? [
                    ['handle' => $snakeId . '.style', 'path' => 'resources/assets/css/style.css', 'type' => 'style', 'scope' => 'route', 'registration' => 'declarative'],
                    ['handle' => $snakeId . '.script', 'path' => 'resources/assets/js/index.js', 'type' => 'script', 'scope' => 'route', 'registration' => 'declarative'],
                ] : [],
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
    }

    private function providerCode(string $namespace, string $studlyName): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace {$namespace};\n\nuse Framework\\Contracts\\Extension\\AbstractExtensionProvider;\nuse Framework\\Contracts\\Extension\\RegistrationContext;\nuse Framework\\Contracts\\Extension\\RuntimeContext;\n\nfinal class {$studlyName}Provider extends AbstractExtensionProvider\n{\n    public function register(RegistrationContext \$context): void\n    {\n    }\n\n    public function boot(RuntimeContext \$context): void\n    {\n    }\n}\n";
    }

    private function translationFile(string $humanName, string $description): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    'name' => '{$humanName}',\n    'title' => '{$humanName}',\n    'description' => '{$description}',\n    'status_ok' => 'OK',\n];\n";
    }

    private function routeTranslationFile(string $snakeId): string
    {
        $slug = str_replace('_', '-', $snakeId);
        return "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    '{$snakeId}_index' => '/extensions/{$slug}',\n];\n";
    }

    private function universalEndpointsFile(string $snakeId): string
    {
        $slug = str_replace('_', '-', $snakeId);
        return "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    'api.v1.{$snakeId}.status' => '/api/v1/extensions/{$slug}/status',\n];\n";
    }

    private function webRoutesCode(string $namespace, string $studlyName, string $snakeId): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nuse {$namespace}\\Http\\{$studlyName}Controller;\n\nreturn [[\n    'path' => __('routes.{$snakeId}_index'),\n    'handler' => [{$studlyName}Controller::class, 'index'],\n    'methods' => ['GET'],\n    'name' => '{$snakeId}.index',\n    'scope' => 'web',\n    'auth' => 'public',\n]];\n";
    }

    private function apiRoutesCode(string $namespace, string $studlyName, string $snakeId): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nuse {$namespace}\\Http\\Api\\{$studlyName}ApiController;\n\nreturn [[\n    'path' => endpoint_resolve('api.v1.{$snakeId}.status'),\n    'handler' => [{$studlyName}ApiController::class, 'status'],\n    'methods' => ['GET'],\n    'name' => 'api.v1.{$snakeId}.status',\n    'scope' => 'api',\n    'auth' => 'public',\n]];\n";
    }

    private function controllerCode(string $namespace, string $studlyName, string $snakeId): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace {$namespace}\\Http;\n\nuse App\\Http\\Psr7Response;\nuse App\\Http\\Response;\n\nfinal class {$studlyName}Controller\n{\n    public function index(): Psr7Response\n    {\n        return Response::html((string)view('@{$snakeId}/index.twig'));\n    }\n}\n";
    }

    private function apiControllerCode(string $namespace, string $studlyName, string $snakeId): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace {$namespace}\\Http\\Api;\n\nuse App\\Http\\Psr7Response;\nuse App\\Http\\Response;\n\nfinal class {$studlyName}ApiController\n{\n    public function status(): Psr7Response\n    {\n        return Response::json([\n            'extension' => '{$snakeId}',\n            'status' => __('{$snakeId}.status_ok'),\n        ]);\n    }\n}\n";
    }

    private function twigTemplateCode(string $snakeId): string
    {
        return "<section class=\"extension-view\" data-extension=\"{$snakeId}\" data-status-endpoint=\"{{ endpoint_url('api.v1.{$snakeId}.status') }}\">\n    <h1>{{ sanitize(__('{$snakeId}.title')) }}</h1>\n    <p>{{ sanitize(__('{$snakeId}.description')) }}</p>\n</section>\n";
    }

    private function stylesheetCode(string $snakeId): string
    {
        return ".extension-view[data-extension=\"{$snakeId}\"] {\n    display: block;\n}\n";
    }

    private function testCode(string $namespace, string $studlyName, string $snakeId): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace {$namespace}\\Tests;\n\nuse App\\Core\\Path;\nuse PHPUnit\\Framework\\TestCase;\n\nfinal class {$studlyName}Test extends TestCase\n{\n    public function testManifestExists(): void\n    {\n        \$manifestPath = Path::base('extensions/local/{$snakeId}/extension.json');\n        self::assertFileExists(\$manifestPath);\n        \$data = json_decode((string)file_get_contents(\$manifestPath), true);\n        self::assertSame('{$snakeId}', \$data['id']);\n        self::assertSame('4.0', \$data['contractVersion']);\n    }\n}\n";
    }

    private function writeJson(string $path, array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            throw new RuntimeException(__('theme.v5.scaffold_encode_failed'));
        }
        $this->write($path, $json . PHP_EOL);
    }

    private function write(string $path, string $content): void
    {
        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException(__('theme.v5.scaffold_write_failed', ['path' => $path]));
        }
    }
}
