<?php

declare(strict_types=1);

namespace App\Mail\Domain\Contracts;

use App\Mail\Domain\ValueObjects\MailContext;

interface MailLayoutInterface
{
    public function getIdentifier(): string;

    public function getName(): string;

    public function getDescription(): string;

    public function render(MailContext $context, string $contentHtml): string;

    public function getCapabilities(): array;
}
