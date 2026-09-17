<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;

class MakePluginCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'make:plugin';
    }

    public function getDescription(): string
    {
        return __('cli.make_plugin_desc');
    }

    public function execute(array $args): int
    {
        $name = trim($args[0] ?? '');
        if ($name === '') {
            echo __('cli.command_result', ['status' => __('cli.status_error'), 'message' => __('cli.plugin_name_required')]) . PHP_EOL;
            return 1;
        }

        $studlyName = ucfirst((string)preg_replace('/[^a-zA-Z0-9]/', '', $name));
        $pluginDir = \App\Core\Path::app('Plugins/' . $studlyName);

        if (is_dir($pluginDir)) {
            echo __('cli.command_result', ['status' => __('cli.status_error'), 'message' => __('cli.plugin_already_exists')]) . PHP_EOL;
            return 1;
        }

        @mkdir($pluginDir . '/Controllers', 0755, true);

        $manifest = [
            'name' => $studlyName,
            'version' => '1.0.0',
            'description' => "Scaffolded plugin {$studlyName}",
            'author' => 'System',
        ];
        file_put_contents($pluginDir . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $pluginClassCode = <<<PHP
<?php

declare(strict_types=1);

namespace App\Plugins\\{$studlyName};

use App\Plugins\PluginInterface;
use App\Core\Container;
use App\Core\Router;

class {$studlyName} implements PluginInterface
{
    public function getName(): string
    {
        return '{$studlyName}';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function register(Container \$container): void
    {
    }

    public function boot(Router \$router): void
    {
    }
}
PHP;
        file_put_contents($pluginDir . "/{$studlyName}.php", $pluginClassCode);

        $controllerCode = <<<PHP
<?php

declare(strict_types=1);

namespace App\Plugins\\{$studlyName}\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use Psr\Http\Message\ResponseInterface;

class {$studlyName}Controller extends ApiController
{
    public function index(): ResponseInterface
    {
        return \$this->jsonResponse(['plugin' => '{$studlyName}', 'status' => 'active']);
    }
}
PHP;
        file_put_contents($pluginDir . "/Controllers/{$studlyName}Controller.php", $controllerCode);

        echo __('cli.command_result', ['status' => __('cli.status_ok'), 'message' => __('cli.plugin_created_success', ['name' => $studlyName])]) . PHP_EOL;
        return 0;
    }
}
