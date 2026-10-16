<?php

declare(strict_types=1);

namespace App\Services\Extension;

use App\Application\Contracts\Extension\ExtensionTrustStoreInterface;
use App\Core\Config;
use App\Core\Env;
use App\Domain\Extension\ValueObjects\TrustVerdict;
use App\Exceptions\SecurityConfigurationException;

final class ExtensionSecurityPolicy
{
    public const CONFIG_KEY_ALLOW_UNSIGNED = 'extensions.security.allow_unsigned';
    public const ENV_ALLOW_UNSIGNED = 'EXTENSIONS_ALLOW_UNSIGNED';

    private readonly ExtensionTrustStoreInterface $trustStore;

    public function __construct(
        private readonly bool $allowUnsigned = false,
        ?ExtensionTrustStoreInterface $trustStore = null
    ) {
        $this->trustStore = $trustStore ?? new ExtensionTrustStore();
    }

    public static function fromConfig(?ExtensionTrustStoreInterface $trustStore = null): self
    {
        $configured = Config::get(self::CONFIG_KEY_ALLOW_UNSIGNED);
        if (is_bool($configured)) {
            return new self($configured, $trustStore);
        }

        if (defined('EXTENSIONS_ALLOW_UNSIGNED')) {
            return new self((bool)constant('EXTENSIONS_ALLOW_UNSIGNED'), $trustStore);
        }

        return new self(Env::bool(self::ENV_ALLOW_UNSIGNED, false), $trustStore);
    }

    public function allowsUnsigned(): bool
    {
        return $this->allowUnsigned;
    }

    public function assertAllowed(string $packageDir, array $manifestData, ?string $source = null): TrustVerdict
    {
        $verdict = $this->trustStore->evaluateTrust($packageDir, $manifestData, $source);

        if ($verdict->status === TrustVerdict::UNSIGNED && $this->allowUnsigned) {
            return $verdict;
        }

        if ($verdict->isInstallable && !$verdict->requiresOverride) {
            return $verdict;
        }

        if ($verdict->status === TrustVerdict::UNSIGNED) {
            throw new SecurityConfigurationException(__('plugins.unsigned_packages_disabled'));
        }

        throw new SecurityConfigurationException(__('plugins.signature_verification_failed'));
    }
}
