<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;

class MakeControllerCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'make:controller';
    }

    public function getDescription(): string
    {
        return __('cli.make_controller_desc');
    }

    public function execute(array $args): int
    {
        $name = $args[0] ?? null;
        if (!$name) {
            echo __('cli.output_line', ['prefix' => __('cli.prefix_error'), 'message' => __('cli.controller_name_required')]) . PHP_EOL;
            return 1;
        }

        $className = ucfirst($name);
        $isApi = str_ends_with($className, 'ApiController') || in_array('--api', $args);
        $dir = $isApi ? \App\Core\Path::app('Http/Controllers/Api/V1') : \App\Core\Path::app('Controllers');

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $filePath = "{$dir}/{$className}.php";
        if (file_exists($filePath)) {
            echo __('cli.output_line', ['prefix' => __('cli.prefix_error'), 'message' => __('cli.controller_exists', ['name' => $className])]) . PHP_EOL;
            return 1;
        }

        $namespace = $isApi ? 'App\Http\Controllers\Api\V1' : 'App\Controllers';
        $stub = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use App\Http\Psr7Request;
use App\Http\Psr7Response;

class {$className}
{
    public function index(Psr7Request \$request): Psr7Response
    {
        return new Psr7Response(200, ['Content-Type' => 'application/json'], json_encode([
            'status' => 'success',
            'message' => __('messages.controller_generated', ['controller' => '{$className}'])
        ]));
    }
}
PHP;

        file_put_contents($filePath, $stub);
        echo __('cli.output_line', ['prefix' => __('cli.prefix_ok'), 'message' => __('cli.controller_created', ['path' => $filePath])]) . PHP_EOL;
        return 0;
    }
}
