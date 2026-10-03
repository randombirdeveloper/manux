<?php

declare(strict_types=1);

namespace App\Mail\Domain\Contracts;

use App\Mail\Domain\Entities\MailTemplateAssignment;

interface MailAssignmentRepositoryInterface
{
    public function getAssignment(string $purpose, string $tenantId = 'default'): ?MailTemplateAssignment;

    public function getAllAssignments(string $tenantId = 'default'): array;

    public function setAssignment(string $purpose, int $templateId, string $tenantId = 'default'): void;

    public function isTemplateAssigned(int $templateId, string $tenantId = 'default'): bool;

    public function removeAssignment(string $purpose, string $tenantId = 'default'): void;
}
