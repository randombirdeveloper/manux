<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

use Framework\Contracts\ServiceBinderInterface;
use Psr\Container\ContainerInterface;

interface RegistrationContext extends ServiceBinderInterface, ContainerInterface
{
    public function extensionId(): string;

    public function extensionBasePath(): string;

    public function getExtensionId(): string;

    public function getBasePath(): string;
}
