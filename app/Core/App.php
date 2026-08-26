<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ExceptionHandler;
use App\Http\Pipeline;
use App\Http\Router;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class App

{
    private Container $container;
    private Translator $translator;
    private Pipeline $pipeline;
    private Router $router;

    public function __construct(Container $container, ?Translator $translator = null, ?Pipeline $pipeline = null, ?Router $router = null)
    {
        $this->container = $container;
        $this->translator = $translator ?? ($container->has(Translator::class) ? $container->get(Translator::class) : new Translator());
        $this->router = $router ?? ($container->has(Router::class) ? $container->get(Router::class) : new Router($this->container));
        $this->pipeline = $pipeline ?? ($container->has(Pipeline::class) ? $container->get(Pipeline::class) : new Pipeline());

        if (!$container->has(App::class)) {
            $container->instance(App::class, $this);
        }
        if (!$container->has(Translator::class)) {
            $container->instance(Translator::class, $this->translator);
        }
        if (!$container->has(Router::class)) {
            $container->instance(Router::class, $this->router);
        }
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $this->pipeline->setFallbackHandler($this->router);
            $response = $this->pipeline->handle($request);

            if ($response->getStatusCode() === 404 && ($request->getUri()?->getPath() === '/' || empty($request->getUri()?->getPath()))) {
                $defaultResponse = new Psr7Response();
                $defaultResponse->getBody()->write($this->translator->trans('messages.framework_active'));
                return $defaultResponse;
            }

            return $response;
        } catch (\Throwable $e) {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }

            $exceptionHandler = $this->container->has(ExceptionHandler::class)
                ? $this->container->get(ExceptionHandler::class)
                : new ExceptionHandler($this->translator);

            return $exceptionHandler->handle($e, $request);
        }
    }

    public function getContainer(): Container
    {
        return $this->container;
    }

    public function getTranslator(): Translator
    {
        return $this->translator;
    }

    public function getPipeline(): Pipeline
    {
        return $this->pipeline;
    }

    public function getRouter(): Router
    {
        return $this->router;
    }
}

