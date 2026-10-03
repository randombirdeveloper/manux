<?php

declare(strict_types=1);

namespace App\Mail\Domain\Contracts;

use App\Mail\Domain\Entities\MailTemplate;
use App\Mail\Domain\Entities\MailTemplateVersion;

interface MailTemplateRepositoryInterface
{
    public function findById(int $id): ?MailTemplate;

    public function findByPurpose(string $purpose, string $tenantId = 'default'): array;

    public function findAll(string $tenantId = 'default'): array;

    public function findVersionById(int $versionId): ?MailTemplateVersion;

    public function findActiveVersion(int $templateId): ?MailTemplateVersion;

    public function findDraftVersion(int $templateId): ?MailTemplateVersion;

    public function findLatestVersionNumber(int $templateId): int;

    public function save(MailTemplate $template): int;

    public function saveVersion(MailTemplateVersion $version): int;

    public function delete(int $id): bool;
}
