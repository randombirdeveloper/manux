<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence\Resource;

use App\Application\Admin\Social\SocialLinkService;
use App\Database\MemoryPdo;
use App\Domain\Enums\SocialPlatform;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Application\Resource\ResourceAdapterInterface;
use App\Settings\SettingsSchemaManager;
use PDO;

class SocialLinksResourceAdapter implements ResourceAdapterInterface
{
    private ?SocialLinkService $socialService;

    public function __construct(?SocialLinkService $socialService = null)
    {
        $this->socialService = $socialService;
    }

    public function getResourceType(): string
    {
        return 'social_links';
    }

    public function getRequiredPermission(): string
    {
        return 'theme.customize';
    }

    public function read(string $tenantId, string $theme): array
    {
        $service = $this->getService();
        return [
            'links' => $service->getLinks(),
        ];
    }

    public function validate(array $mutations, string $tenantId, string $theme): array
    {
        $errors = [];
        $links = $mutations['links'] ?? $mutations;

        if (!is_array($links)) {
            return ['Social links must be an array.'];
        }

        foreach ($links as $idx => $link) {
            if (!is_array($link)) {
                $errors[] = "Social link at index {$idx} must be an object.";
                continue;
            }

            $platform = strtolower(trim((string)($link['platform'] ?? '')));
            if (!SocialPlatform::isValid($platform)) {
                $errors[] = "Invalid social platform '{$platform}' at index {$idx}.";
            }

            $url = trim((string)($link['url'] ?? ''));
            if ($url === '') {
                $errors[] = "Social link URL at index {$idx} cannot be empty.";
            } elseif ($url !== '#' && !str_starts_with($url, '/') && !filter_var($url, FILTER_VALIDATE_URL)) {
                $errors[] = "Invalid URL format '{$url}' at index {$idx}.";
            }
        }

        return $errors;
    }

    public function apply(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $mutations): array
    {
        $errors = $this->validate($mutations, $tenantId, $theme);
        if (!empty($errors)) {
            throw new ValidationException(['social_links' => $errors]);
        }

        $before = $this->read($tenantId, $theme);
        $links = array_key_exists('links', $mutations) ? (array)$mutations['links'] : $mutations;

        $service = $this->getService();
        $service->saveLinks($links);

        return [
            'before' => $before,
            'after' => $this->read($tenantId, $theme),
        ];
    }

    public function rollback(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $snapshotBefore): void
    {
        $links = $snapshotBefore['links'] ?? [];
        $service = $this->getService();
        $service->saveLinks(is_array($links) ? $links : []);
    }

    private function getService(): SocialLinkService
    {
        if ($this->socialService !== null) {
            return $this->socialService;
        }

        $settingsManager = function_exists('app') && app()->has(SettingsSchemaManager::class)
            ? app(SettingsSchemaManager::class)
            : new SettingsSchemaManager();

        return new SocialLinkService($settingsManager);
    }
}
