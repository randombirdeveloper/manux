<?php

declare(strict_types=1);

namespace Framework\Adapter\Source;

use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\Source\DirectoryExtensionSource;

final class LocalDirectoryExtensionSource implements ExtensionSourceInterface
{
    private DirectoryExtensionSource $delegate;

    public function __construct(array $directories, ?ManifestHydrator $hydrator = null)
    {
        $this->delegate = new DirectoryExtensionSource($directories, $hydrator);
    }

    public function discover(): iterable
    {
        return $this->delegate->discover();
    }

    public function getFingerprint(): string
    {
        return $this->delegate->getFingerprint();
    }
}
