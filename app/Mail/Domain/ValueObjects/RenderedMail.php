<?php

declare(strict_types=1);

namespace App\Mail\Domain\ValueObjects;

final readonly class RenderedMail
{
    public function __construct(
        public string $subject,
        public ?string $preheader,
        public string $htmlBody,
        public string $plainTextBody
    ) {
    }
}
