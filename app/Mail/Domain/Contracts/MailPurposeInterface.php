<?php

declare(strict_types=1);

namespace App\Mail\Domain\Contracts;

interface MailPurposeInterface
{
    public function getIdentifier(): string;

    public function getName(): string;

    public function getDescription(): string;

    public function getDefaultLayoutId(): string;

    public function getAvailableVariables(): array;

    public function getSampleData(string $locale = 'tr'): array;

    public function getRequiredBlockTypes(): array;

    public function getDefaultSubject(string $locale = 'tr'): string;

    public function getDefaultPreheader(string $locale = 'tr'): ?string;

    public function getDefaultDocument(string $locale = 'tr'): array;

    public function validateDocument(array $blocks): array;
}
