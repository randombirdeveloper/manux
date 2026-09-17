<?php

declare(strict_types=1);

namespace Framework;

use Framework\Adapter\Http\DefaultErrorHandler;
use Framework\Contracts\ErrorHandlerInterface;
use Framework\Contracts\PipelineInterface;
use Framework\Contracts\RouterInterface;
use Framework\Contracts\ScopedContainerInterface;
use Framework\Contracts\TranslatorInterface;
use Framework\Engine\BootCoordinator;
use Framework\Engine\Installer\RouteInstaller;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class Application
{
    private ContainerInterface $container;
    private RouterInterface $router;
    private PipelineInterface $pipeline;
    private ?TranslatorInterface $translator;
    private ?BootCoordinator $bootCoordinator;
    private ErrorHandlerInterface $errorHandler;

    public function __construct(
        ContainerInterface $container,
        RouterInterface $router,
        PipelineInterface $pipeline,
        ?TranslatorInterface $translator = null,
        ?BootCoordinator $bootCoordinator = null,
        ?ErrorHandlerInterface $errorHandler = null
    ) {
        $this->container = $container;
        $this->router = $router;
        $this->pipeline = $pipeline;
        $this->translator = $translator;
        $this->bootCoordinator = $bootCoordinator;
        $this->errorHandler = $errorHandler ?? new DefaultErrorHandler();
    }

    public function boot(): void
    {
        if ($this->bootCoordinator !== null) {
            $snapshot = $this->bootCoordinator->boot($this->container);
            $aggregator = $this->bootCoordinator->getContributionAggregator();
            $installer = new RouteInstaller($this->router);
            foreach ($snapshot->getActiveExtensionIds() as $extId) {
                $extRoutes = $aggregator->getRoutes($extId);
                if (!empty($extRoutes)) {
                    $installer->install($extId, $extRoutes);
                }
            }
        }
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $this->pipeline->setFallbackHandler($this->router);
            return $this->pipeline->handle($request);
        } catch (Throwable $e) {
            return $this->errorHandler->handle($e, $request);
        } finally {
            if ($this->container instanceof ScopedContainerInterface) {
                $this->container->forgetScoped();
            }
        }
    }

    public function getContainer(): ContainerInterface
    {
        return $this->container;
    }

    public function getRouter(): RouterInterface
    {
        return $this->router;
    }

    public function getPipeline(): PipelineInterface
    {
        return $this->pipeline;
    }

    public function getTranslator(): ?TranslatorInterface
    {
        return $this->translator;
    }

    public function getBootCoordinator(): ?BootCoordinator
    {
        return $this->bootCoordinator;
    }

    public function getErrorHandler(): ErrorHandlerInterface
    {
        return $this->errorHandler;
    }
}
