<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Routing\RouteCatalog;
use App\Http\Router;
use App\I18n\Translator;

final class DebugRoutesCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Router $router = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'debug:routes';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.routes_desc') ?? __('debug.cli.routes_desc');
    }

    public function execute(array $args): int
    {
        $title = $this->translator?->trans('debug.cli.routes_title') ?? __('debug.cli.routes_title');
        echo $title . PHP_EOL;

        $routes = [];
        if ($this->router !== null) {
            $routes = $this->router->getRoutes();
        } else {
            $catalog = RouteCatalog::getDefaultInstance();
            foreach ($catalog->toArray() as $name => $def) {
                $routes[] = [
                    'method' => $def['method'] ?? 'GET',
                    'path' => $def['path'] ?? '/' . $name,
                    'handler' => $def['handler'] ?? $name,
                    'middlewares' => $def['middlewares'] ?? [],
                ];
            }
        }

        $colMethod = $this->translator?->trans('debug.cli.method') ?? __('debug.cli.method');
        $colPath = $this->translator?->trans('debug.cli.path') ?? __('debug.cli.path');
        $colHandler = $this->translator?->trans('debug.cli.handler') ?? __('debug.cli.handler');

        $header = sprintf('%-8s | %-35s | %s', $colMethod, $colPath, $colHandler);
        $separator = str_repeat('-', max(10, strlen($header)));
        echo $header . PHP_EOL;
        echo $separator . PHP_EOL;

        foreach ($routes as $route) {
            $method = (string)($route['method'] ?? 'GET');
            $path = (string)($route['path'] ?? '/');
            $handler = is_string($route['handler']) ? $route['handler'] : (is_array($route['handler']) ? ($route['handler'][0] . '@' . $route['handler'][1]) : 'Closure');

            $row = sprintf('%-8s | %-35s | %s', $method, $path, $handler);
            echo $row . PHP_EOL;
        }

        return 0;
    }
}
