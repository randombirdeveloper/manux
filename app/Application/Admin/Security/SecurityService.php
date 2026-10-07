<?php

declare(strict_types=1);

namespace App\Application\Admin\Security;

use App\Application\Contracts\FirewallManagerInterface;

final class SecurityService
{
    public function __construct(
        private readonly FirewallManagerInterface $firewallManager
    ) {
    }

    public function getBannedIps(): array
    {
        return $this->firewallManager->getBannedIps();
    }

    public function getSecurityChecklist(): array
    {
        return $this->firewallManager->getSecurityChecklist();
    }

    public function banIp(string $ip, string $reason): void
    {
        if ($ip !== '') {
            $this->firewallManager->banIp($ip, $reason);
        }
    }

    public function unbanIp(int $id): void
    {
        $this->firewallManager->unbanIp($id);
    }
}
