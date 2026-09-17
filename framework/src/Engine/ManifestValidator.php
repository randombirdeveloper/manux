<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\ProviderFactoryInterface;
use Framework\Engine\Exception\DuplicateExtensionException;
use Framework\Engine\Exception\IncompatibleProviderException;
use Framework\Engine\Exception\InvalidManifestException;
use Framework\Engine\Exception\ProviderClassNotFoundException;

final class ManifestValidator
{
    private const ERROR_EMPTY_ID = 'Extension manifest id must not be empty.';
    private const ERROR_EMPTY_PROVIDER = 'Extension manifest providerClass must not be empty for id: ';
    private const ERROR_CLASS_NOT_FOUND = 'Extension provider class does not exist: ';
    private const ERROR_MUST_IMPLEMENT = 'Extension provider must implement ExtensionProviderInterface: ';
    private const ERROR_DUPLICATE_ID = 'Duplicate extension manifest id: ';

    private ?ProviderFactoryInterface $providerFactory;
    private bool $requireClassExists;

    public function __construct(?ProviderFactoryInterface $providerFactory = null, bool $requireClassExists = false)
    {
        $this->providerFactory = $providerFactory;
        $this->requireClassExists = $requireClassExists;
    }

    public function validate(ExtensionManifest $manifest, array $existingIds = []): void
    {
        $id = trim($manifest->getId());
        if ($id === '') {
            throw new InvalidManifestException(self::ERROR_EMPTY_ID);
        }

        if (in_array($id, $existingIds, true)) {
            throw new DuplicateExtensionException(self::ERROR_DUPLICATE_ID . $id);
        }

        $provider = trim($manifest->getProviderClass());
        if ($provider === '') {
            throw new InvalidManifestException(self::ERROR_EMPTY_PROVIDER . $id);
        }

        if ($this->requireClassExists && !class_exists($provider)) {
            throw new ProviderClassNotFoundException(self::ERROR_CLASS_NOT_FOUND . $provider);
        }

        if (class_exists($provider)) {
            $factory = $this->providerFactory ?? new NativeProviderFactory();
            if (!$factory->supports($provider)) {
                throw new IncompatibleProviderException(self::ERROR_MUST_IMPLEMENT . $provider);
            }
        }
    }
}
