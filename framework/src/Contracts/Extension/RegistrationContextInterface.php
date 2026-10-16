<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

use Framework\Contracts\ServiceBinderInterface;
use Psr\Container\ContainerInterface;

interface RegistrationContextInterface extends ServiceBinderInterface, ContainerInterface
{
    public function extensionId(): string;

    public function extensionBasePath(): string;

    public function getExtensionId(): string;

    public function getBasePath(): string;

    public function resourcePath(string $relativePath): string;

    public function requireCapability(string $capability): void;

    public function addContribution(ContributionEnvelope $contribution): void;

    public function contribute(mixed $contribution): void;

    public function tag(string $serviceId, string $tagName): void;

    public function getTagged(string $tagName): array;
}
