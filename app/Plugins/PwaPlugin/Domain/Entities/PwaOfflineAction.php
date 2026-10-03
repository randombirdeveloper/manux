<?php

declare(strict_types=1);

namespace App\Plugins\PwaPlugin\Domain\Entities;

final class PwaOfflineAction
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $user_id = 0;
    public string $action_type = '';
    public string $payload = '{}';
    public string $client_mutation_id = '';
    public string $status = 'pending';
    public int $retry_count = 0;
    public ?string $error_message = null;
    public string $created_at = '';
    public ?string $synced_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }

    public function getPayloadData(): array
    {
        $decoded = json_decode($this->payload, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function setPayloadData(array $data): void
    {
        $encoded = json_encode($data, JSON_UNESCAPED_UNICODE);
        $this->payload = is_string($encoded) ? $encoded : '{}';
    }

    public function isSynced(): bool
    {
        return $this->status === 'synced';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function markSynced(): void
    {
        $this->status = 'synced';
        $this->synced_at = date('Y-m-d H:i:s');
        $this->error_message = null;
    }

    public function markFailed(string $error): void
    {
        $this->status = 'failed';
        $this->error_message = $error;
        $this->retry_count++;
    }
}
