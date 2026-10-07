<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Entities;

use App\Plugins\BlogPlugin\Domain\Enums\BlogMediaRole;

class BlogMedia
{
    public function __construct(
        private ?int $id,
        private string $tenantId,
        private int $authorId,
        private string $filename,
        private string $filepath,
        private int $fileSize,
        private string $mimeType,
        private BlogMediaRole $role,
        private string $checksum,
        private string $createdAt
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getAuthorId(): int
    {
        return $this->authorId;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function setFilename(string $filename): void
    {
        $this->filename = $filename;
    }

    public function getFilepath(): string
    {
        return $this->filepath;
    }

    public function setFilepath(string $filepath): void
    {
        $this->filepath = $filepath;
    }

    public function getFileSize(): int
    {
        return $this->fileSize;
    }

    public function setFileSize(int $fileSize): void
    {
        $this->fileSize = $fileSize;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function setMimeType(string $mimeType): void
    {
        $this->mimeType = $mimeType;
    }

    public function getRole(): BlogMediaRole
    {
        return $this->role;
    }

    public function setRole(BlogMediaRole $role): void
    {
        $this->role = $role;
    }

    public function getChecksum(): string
    {
        return $this->checksum;
    }

    public function setChecksum(string $checksum): void
    {
        $this->checksum = $checksum;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'author_id' => $this->authorId,
            'filename' => $this->filename,
            'filepath' => $this->filepath,
            'file_size' => $this->fileSize,
            'mime_type' => $this->mimeType,
            'role' => $this->role->value,
            'checksum' => $this->checksum,
            'created_at' => $this->createdAt,
        ];
    }
}
