<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\SavedSearchStatus;

final class SavedSearch
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $user_id = 0;
    public string $name = '';
    public string $criteria_json = '{}';
    public int $notify_in_app = 1;
    public int $notify_email_digest = 0;
    public int $last_scanned_id = 0;
    public int $status = 1;
    public int $revision = 1;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
        $this->status = SavedSearchStatus::ACTIVE->value;
    }

    public function getStatus(): SavedSearchStatus
    {
        return SavedSearchStatus::fromValue($this->status);
    }

    public function setStatus(int|string|SavedSearchStatus $status): void
    {
        $this->status = SavedSearchStatus::fromValue($status)->value;
    }

    public function isActive(): bool
    {
        return $this->getStatus() === SavedSearchStatus::ACTIVE;
    }

    public function isPaused(): bool
    {
        return $this->getStatus() === SavedSearchStatus::PAUSED;
    }

    public function isDisabled(): bool
    {
        return $this->getStatus() === SavedSearchStatus::DISABLED;
    }

    public function getCriteria(): array
    {
        $decoded = json_decode($this->criteria_json, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function setCriteria(array $criteria): void
    {
        $this->criteria_json = (string)json_encode($criteria, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
