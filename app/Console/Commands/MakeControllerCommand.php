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
        return 'Generate a new Web or API Controller class stub';
    }

    public function execute(array $args): int
    {
        $name = $args[0] ?? null;
        if (!$name) {
            echo "[ ERROR ] Please specify controller name (e.g., bin/console make:controller ThreadController)\n";
            return 1;
        }

        $className = ucfirst($name);
        $isApi = str_ends_with($className, 'ApiController') || in_array('--api', $args);
        $dir = $isApi ? __DIR__ . '/../../Http/Controllers/Api/V1' : __DIR__ . '/../../Controllers';
        
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $filePath = "{$dir}/{$className}.php";
        if (file_exists($filePath)) {
            echo "[ ERROR ] Controller {$className} already exists!\n";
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
            'message' => 'Controller {$className} generated successfully'
        ]));
    }
}
PHP;

        file_put_contents($filePath, $stub);
        echo "[ OK ] Controller created at: {$filePath}\n";
        return 0;
    }
}
