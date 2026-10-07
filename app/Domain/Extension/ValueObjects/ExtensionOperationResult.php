<?php

declare(strict_types=1);

namespace App\Domain\Extension\ValueObjects;

final readonly class ExtensionOperationResult
{
    public function __construct(
        public string $operationUuid,
        public string $extensionId,
        public string $status,
        public bool $success,
        public array $executedSteps = [],
        public ?string $errorKey = null,
        public ?string $errorMessage = null,
        public ?string $backupPath = null
    ) {
    }

    public static function committed(string $uuid, string $extensionId, array $steps, ?string $backupPath = null): self
    {
        return new self(
            operationUuid: $uuid,
            extensionId: $extensionId,
            status: 'committed',
            success: true,
            executedSteps: $steps,
            backupPath: $backupPath
        );
    }

    public static function rolledBack(string $uuid, string $extensionId, array $steps, string $errorKey, string $errorMessage, ?string $backupPath = null): self
    {
        return new self(
            operationUuid: $uuid,
            extensionId: $extensionId,
            status: 'rolled_back',
            success: false,
            executedSteps: $steps,
            errorKey: $errorKey,
            errorMessage: $errorMessage,
            backupPath: $backupPath
        );
    }

    public function toArray(): array
    {
        return [
            'operation_uuid' => $this->operationUuid,
            'extension_id' => $this->extensionId,
            'status' => $this->status,
            'success' => $this->success,
            'executed_steps' => $this->executedSteps,
            'error_key' => $this->errorKey,
            'error_message' => $this->errorMessage,
            'backup_path' => $this->backupPath,
        ];
    }
}
