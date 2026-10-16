<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Exceptions\SecurityConfigurationException;
use App\Services\Extension\ExtensionSecurityPolicy;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Engine\ManifestValidator;

final class VerifiedExtensionSource implements ExtensionSourceInterface
{
    public function __construct(
        private readonly ExtensionSourceInterface $source,
        private readonly ExtensionSecurityPolicy $securityPolicy,
        private readonly string $sourceName
    ) {
    }

    public function discover(): iterable
    {
        foreach ($this->source->discover() as $manifest) {
            if (!$manifest instanceof ExtensionManifest) {
                continue;
            }

            $manifestPath = $manifest->getBasePath() . DIRECTORY_SEPARATOR . 'extension.json';
            $raw = file_get_contents($manifestPath);
            $data = $raw === false ? null : json_decode($raw, true);
            if (!is_array($data)) {
                throw new SecurityConfigurationException(__('errors.invalid_upload_content'));
            }

            ManifestValidator::validateRawManifest($data);
            $this->securityPolicy->assertAllowed($manifest->getBasePath(), $data, $this->sourceName);
            yield $manifest;
        }
    }

    public function getFingerprint(): string
    {
        return hash('xxh128', implode('|', [
            $this->sourceName,
            $this->securityPolicy->allowsUnsigned() ? 'unsigned-allowed' : 'signed-only',
            $this->source->getFingerprint(),
        ]));
    }
}
