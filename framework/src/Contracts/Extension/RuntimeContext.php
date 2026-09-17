<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

use Psr\Container\ContainerInterface;

interface RuntimeContext extends ContainerInterface
{
    public function getExtensionId(): string;

    public function getBasePath(): string;

    public function getEnvironment(): string;

    public function isDebug(): bool;
}
