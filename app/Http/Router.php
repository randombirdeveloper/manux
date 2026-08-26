<?php

declare(strict_types=1);

namespace App\Http;

use App\Core\Container;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class Router implements RequestHandlerInterface
{
    private array $routes = [];
    private string $groupPrefix = '';
    private array $groupMiddlewares = [];
    private Container $container;

    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
    }

    public function get(string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    public function put(string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middlewares);
    }

    public function delete(string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middlewares);
    }

    public function patch(string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $this->addRoute('PATCH', $path, $handler, $middlewares);
    }

    public function group(string $prefix, callable $callback, array $middlewares = []): void
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddlewares = $this->groupMiddlewares;

        $this->groupPrefix = $previousPrefix . '/' . trim($prefix, '/');
        $this->groupMiddlewares = array_merge($previousMiddlewares, $middlewares);

        $callback($this);

        $this->groupPrefix = $previousPrefix;
        $this->groupMiddlewares = $previousMiddlewares;
    }

    private function addRoute(string $method, string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $fullPath = rtrim($this->groupPrefix . '/' . trim($path, '/'), '/');
        if ($fullPath === '') {
            $fullPath = '/';
        }

        $allMiddlewares = array_merge($this->groupMiddlewares, $middlewares);

        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $fullPath,
            'handler' => $handler,
            'middlewares' => $allMiddlewares,
        ];
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $uri = $request->getUri()->getPath();
        if (empty($uri) || $uri === '/') {
            $uri = $request->getServerParams()['REQUEST_URI'] ?? '/';
        }
        $pos = strpos($uri, '?');
        if ($pos !== false) {
            $uri = substr($uri, 0, $pos);
        }
        $uri = rtrim($uri, '/');
        if ($uri === '') {
            $uri = '/';
        }

        $method = strtoupper($request->getMethod());

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $pattern = preg_replace_callback('/\{([a-zA-Z0-9_]+)(?::([^}]+))?\}/', function ($matches) {
                $param = $matches[1];
                $regex = $matches[2] ?? '[^/]+';
                return '(?P<' . $param . '>' . $regex . ')';
            }, $route['path']);

            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $request = $request->withAttribute($key, $value);
                    }
                }

                if (!empty($route['middlewares'])) {
                    $pipeline = new Pipeline();
                    foreach ($route['middlewares'] as $mw) {
                        $instance = is_string($mw) ? $this->container->get($mw) : $mw;
                        $pipeline->pipe($instance);
                    }
                    $pipeline->setFallbackHandler(new class($this, $route['handler']) implements RequestHandlerInterface {
                        public function __construct(private Router $router, private mixed $handler) {}
                        public function handle(ServerRequestInterface $request): ResponseInterface {
                            return $this->router->dispatchHandler($this->handler, $request);
                        }
                    });
                    return $pipeline->handle($request);
                }

                return $this->dispatchHandler($route['handler'], $request);
            }
        }

        $view = new \App\View\TemplateEngine();
        $adminBasePath = '/' . (function_exists('admin_prefix') ? admin_prefix() : 'admin');
        $isAdminRequest = str_starts_with($uri, $adminBasePath) || str_contains($uri, $adminBasePath);

        try {
            if ($isAdminRequest) {
                $pageHtml = $view->render('admin/errors/404', [
                    'pageTitle' => __('admin.login.not_found_title'),
                ], null);
            } else {
                $pageHtml = $view->render('errors/404', [
                    'pageTitle' => __('messages.not_found_404'),
                ], null);
            }
        } catch (\Throwable) {
            $settingsMgr = new \App\Settings\SettingsSchemaManager();
            $customTitle = (string)$settingsMgr->getSetting('custom_404_title', '404 - Sayfa Bulunamadı');
            $customContent = (string)$settingsMgr->getSetting('custom_404_content', 'Aradığınız sayfa mevcut değil veya başka bir adrese taşınmış olabilir.');
            $customCss = (string)$settingsMgr->getSetting('custom_404_css', '');
            $innerHtml = "<style>{$customCss}</style><div class='card text-center p-8 my-8'><h1 class='text-4xl text-primary mb-4'>" . htmlspecialchars($customTitle) . "</h1><p class='text-lg text-muted mb-6'>" . nl2br(htmlspecialchars($customContent)) . "</p><a href='" . url('/') . "' class='btn btn--primary'>Ana Sayfaya Dön</a></div>";
            try {
                $pageHtml = $view->renderLayout('layouts/main', ['content' => $innerHtml, 'title' => $customTitle]);
            } catch (\Throwable) {
                $pageHtml = $innerHtml;
            }
        }

        $response = new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8']);
        $response->getBody()->write($pageHtml);
        return $response;
    }

    public function dispatchHandler(callable|string|array $handler, ServerRequestInterface $request): ResponseInterface
    {
        if (is_callable($handler)) {
            $result = call_user_func($handler, $request);
        } elseif (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = $this->container->get($class);
            $result = call_user_func([$controller, $method], $request);
        } elseif (is_string($handler) && str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler, 2);
            $controller = $this->container->get($class);
            $result = call_user_func([$controller, $method], $request);
        } else {
            throw new \InvalidArgumentException("Invalid route handler provided");
        }

        if ($result instanceof ResponseInterface) {
            return $result;
        }

        $response = new Psr7Response();
        if (is_array($result)) {
            $response = $response->withHeader('Content-Type', 'application/json');
            $response->getBody()->write(json_encode($result, JSON_UNESCAPED_UNICODE));
        } else {
            $response->getBody()->write((string)$result);
        }

        return $response;
    }
}

