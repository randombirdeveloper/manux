<?php

declare(strict_types=1);

namespace App\Mail\Domain\Contracts;

use App\Mail\Domain\ValueObjects\MailContext;

interface MailBlockInterface
{
    public function getType(): string;

    public function getLabel(): string;

    public function getDescription(): string;

    public function getIcon(): string;

    public function getFieldSchema(): array;

    public function getDefaultProps(): array;

    public function validate(array $props): array;

    public function render(array $props, MailContext $context): string;

    public function renderPlainText(array $props, MailContext $context): string;
}
