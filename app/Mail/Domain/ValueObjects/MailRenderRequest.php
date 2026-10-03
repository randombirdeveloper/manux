<?php

declare(strict_types=1);

namespace App\Mail\Domain\ValueObjects;

final readonly class MailRenderRequest
{
    public function __construct(
        public string $layoutId,
        public array $document,
        public string $purpose,
        public array $variables = [],
        public string $locale = 'tr',
        public string $tenantId = 'default',
        public ?string $subject = null,
        public ?string $preheader = null,
        public bool $isPreview = false
    ) {
    }
}
