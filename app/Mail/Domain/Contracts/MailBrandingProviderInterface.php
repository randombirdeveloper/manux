<?php

declare(strict_types=1);

namespace App\Mail\Domain\Contracts;

use App\Mail\Domain\ValueObjects\MailBranding;

interface MailBrandingProviderInterface
{
    public function getBranding(string $tenantId = 'default'): MailBranding;
}
