<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\EndpointOverrideRepositoryInterface;
use App\Application\Contracts\ServiceEndpointResolverInterface;
use App\Core\Config;
use App\Core\FileLoader;
use App\Core\I18n\UniversalCatalog;
use App\Core\I18n\UniversalCatalogInterface;
use App\Core\Path;
use App\Infrastructure\Security\NetworkSecurityPolicy;
use InvalidArgumentException;
use RuntimeException;

final class ServiceEndpointResolver implements ServiceEndpointResolverInterface
{
    private static ?self $defaultInstance = null;
    private UniversalCatalogInterface $universalCatalog;
    private ?EndpointOverrideRepositoryInterface $overrideRepository;
    private array $servicesCatalog = [];

    public function __construct(
        ?UniversalCatalogInterface $universalCatalog = null,
        ?EndpointOverrideRepositoryInterface $overrideRepository = null
    ) {
        $this->universalCatalog = $universalCatalog ?? UniversalCatalog::getDefaultInstance();
        $this->overrideRepository = $overrideRepository;
        $this->loadUniversalServices();
    }

    public static function getDefaultInstance(): self
    {
        if (self::$defaultInstance === null) {
            self::$defaultInstance = new self();
        }

        return self::$defaultInstance;
    }

    public static function setDefaultInstance(?self $instance): void
    {
        self::$defaultInstance = $instance;
    }

    public function resolve(string $serviceKey, ?int $tenantId = null, array $params = []): string
    {
        $rawUrl = $this->findRawUrl($serviceKey, $tenantId);
        if ($rawUrl === null) {
            throw new InvalidArgumentException("Unknown external service endpoint '{$serviceKey}'.");
        }

        $interpolated = $this->interpolate($rawUrl, $params, $serviceKey);

        if (!$this->validateUrlSecurity($interpolated)) {
            throw new RuntimeException("External service URL '{$interpolated}' failed security validation (SSRF / HTTPS check).");
        }

        return $interpolated;
    }

    public function validateUrlSecurity(string $url, bool $allowHttpForLocal = false): bool
    {
        if (trim($url) === '') {
            return false;
        }

        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            return false;
        }

        $scheme = strtolower((string)$parts['scheme']);
        $host = strtolower((string)$parts['host']);

        $isLocal = NetworkSecurityPolicy::isLocalHost($host);
        if ($scheme !== NetworkSecurityPolicy::SCHEME_HTTPS) {
            if (!($allowHttpForLocal && $isLocal)) {
                return false;
            }
        }

        if (NetworkSecurityPolicy::isPrivateOrReservedHost($host)) {
            if (!($allowHttpForLocal && $isLocal)) {
                return false;
            }
        }

        return true;
    }

    private function findRawUrl(string $serviceKey, ?int $tenantId): ?string
    {
        $parts = explode('.', $serviceKey, 2);
        $svcKey = $parts[0];
        $epKey = $parts[1] ?? 'default';

        $configVal = Config::get("services.{$serviceKey}.url") ?? Config::get("services.{$serviceKey}");
        if (is_string($configVal) && $configVal !== '') {
            return $configVal;
        }

        if ($this->overrideRepository !== null) {
            $override = $this->overrideRepository->findOverride($svcKey, $epKey, $tenantId);
            if ($override !== null && $override->url_template !== '') {
                return $override->url_template;
            }
        }

        if ($tenantId !== null && $tenantId > 0 && function_exists('app') && app()->has(\App\Database\EntityManager::class)) {
            $settingKey = "services.{$serviceKey}.url";
            $dbVal = Config::get("tenant_{$tenantId}_{$settingKey}");
            if (is_string($dbVal) && $dbVal !== '') {
                return $dbVal;
            }
        }

        if (isset($this->servicesCatalog[$serviceKey])) {
            return $this->servicesCatalog[$serviceKey];
        }

        $directVal = $this->universalCatalog->get("services.{$serviceKey}");
        if (is_string($directVal) && $directVal !== '') {
            return $directVal;
        }

        return null;
    }

    private function interpolate(string $template, array $params, string $serviceKey): string
    {
        $usedKeys = [];

        $result = preg_replace_callback('/\{([a-zA-Z0-9_]+)(?::[^}]+)?\}|:([a-zA-Z0-9_]+)/', function (array $matches) use ($params, &$usedKeys, $serviceKey): string {
            $paramName = !empty($matches[1]) ? $matches[1] : (string)($matches[2] ?? '');
            if (!array_key_exists($paramName, $params)) {
                throw new InvalidArgumentException("Missing required parameter '{$paramName}' for service '{$serviceKey}'.");
            }

            $usedKeys[$paramName] = true;
            return rawurlencode((string)$params[$paramName]);
        }, $template);

        return (string)$result;
    }

    private function loadUniversalServices(): void
    {
        $servicesPath = Path::resources('i18n/universal/services.php');
        if (file_exists($servicesPath)) {
            $data = (array)FileLoader::load($servicesPath);
            $flattened = [];
            $this->flatten($data, '', $flattened);
            $this->servicesCatalog = $flattened;
        }
    }

    private function flatten(array $array, string $prefix, array &$results): void
    {
        foreach ($array as $key => $value) {
            $fullKey = $prefix !== '' ? "{$prefix}.{$key}" : (string)$key;
            if (is_array($value)) {
                $this->flatten($value, $fullKey, $results);
            } elseif (is_string($value)) {
                $results[$fullKey] = $value;
            }
        }
    }
}
