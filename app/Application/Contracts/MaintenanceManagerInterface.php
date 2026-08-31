<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface MaintenanceManagerInterface
{
    public function isMaintenanceActive(): bool;
    public function getMaintenanceMessage(): string;
    public function getAllowedIps(): string;
    public function updateMaintenance(bool $active, string $message = '', string $allowedIps = ''): void;
    public function clearCache(): void;
    public function optimizeDatabase(): void;
    public function pruneData(string $type): void;
}
