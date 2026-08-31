<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface FirewallManagerInterface
{
    public function getBannedIps(): array;
    public function banIp(string $ip, string $reason = ''): void;
    public function unbanIp(int $id): void;
    public function getSecurityChecklist(): array;
}
