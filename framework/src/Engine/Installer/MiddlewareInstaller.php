<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\PipelineInterface;
use Psr\Http\Server\MiddlewareInterface;

final class MiddlewareInstaller implements ContributionInstallerInterface
{
    private PipelineInterface $pipeline;
    private array $installedMiddlewares = [];

    public function __construct(PipelineInterface $pipeline)
    {
        $this->pipeline = $pipeline;
    }

    public function install(string $extensionId, array $contributions): void
    {
        foreach ($contributions as $middleware) {
            if ($middleware instanceof MiddlewareInterface) {
                $this->pipeline->pipe($middleware);
                $this->installedMiddlewares[$extensionId][] = $middleware;
            }
        }
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedMiddlewares[$extensionId]);
    }
}
