<?php

declare(strict_types=1);

namespace App\Mail\Domain\Contracts;

interface TemplatedMailSenderInterface
{
    public function send(
        string $purpose,
        string|array $to,
        array $data = [],
        ?string $locale = null,
        ?int $templateId = null,
        string $tenantId = 'default',
        array $headers = []
    ): bool;
}
