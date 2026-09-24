<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use DateTimeImmutable;

interface MaintenanceManagerInterface
{
    public function isMaintenanceActive(?DateTimeImmutable $now = null): bool;
    public function getMaintenanceStatus(?DateTimeImmutable $now = null): string;
    public function getMaintenanceMessage(): string;
    public function getMaintenanceTitle(): string;
    public function getAllowedIps(): string;
    public function isIpAllowed(string $ip): bool;
    public function getMaintenanceConfig(): array;
    public function updateMaintenanceConfig(array $config): void;
    public function updateMaintenance(bool $active, string $message = '', string $allowedIps = ''): void;
    public function getPosters(): array;
    public function uploadPoster(string $tempFilePath, string $originalName): string;
    public function deletePoster(string $filename): bool;
    public function resetPosters(): void;
    public function clearCache(): void;
    public function optimizeDatabase(): void;
    public function pruneData(string $type): void;
}
