<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface CaptchaProviderInterface
{
    public function verify(?string $token, ?string $remoteIp = null): bool;
}
