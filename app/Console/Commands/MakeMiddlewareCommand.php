<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;

final class MakeMiddlewareCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'make:middleware';
    }

    public function getDescription(): string
    {
        return $this->trans('cli.make_middleware_desc');
    }

    public function execute(array $args): int
    {
        $rawName = $args[0] ?? null;
        if (!$rawName) {
            $msg = $this->trans('cli.middleware_name_required');
            echo $this->trans('cli.error_line', ['message' => $msg]) . PHP_EOL;
            return 1;
        }

        $middlewareName = ucfirst($rawName);
        if (!str_ends_with($middlewareName, 'Middleware')) {
            $middlewareName .= 'Middleware';
        }

        $dir = \App\Core\Path::app('Http/Middlewares');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $filePath = "{$dir}/{$middlewareName}.php";

        $stub = "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Http\\Middlewares;\n\nuse Psr\\Http\\Message\\ResponseInterface;\nuse Psr\\Http\\Message\\ServerRequestInterface;\nuse Psr\\Http\\Server\\MiddlewareInterface;\nuse Psr\\Http\\Server\\RequestHandlerInterface;\n\nfinal class {$middlewareName} implements MiddlewareInterface\n{\n    public function process(ServerRequestInterface \$request, RequestHandlerInterface \$handler): ResponseInterface\n    {\n        return \$handler->handle(\$request);\n    }\n}\n";

        file_put_contents($filePath, $stub);

        $prefix = $this->trans('cli.prefix_success');
        $msg = $this->trans('cli.middleware_created', ['path' => $filePath]);
        echo $this->trans('cli.output_line', ['prefix' => $prefix, 'message' => $msg]) . PHP_EOL;

        return 0;
    }

    private function trans(string $key, array $params = []): string
    {
        return $this->translator?->trans($key, $params) ?? __($key, $params);
    }
}
