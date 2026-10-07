<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Model;

class MigrationStep
{
    public ?int $id = null;
    public string $run_uuid = '';
    public string $step_key = '';
    public string $phase = 'initial_copy';
    public string $status = 'pending';
    public ?string $cursor_state = null;
    public int $total_items = 0;
    public int $processed_items = 0;
    public int $failed_items = 0;
    public ?string $error_message = null;
    public ?string $started_at = null;
    public ?string $completed_at = null;

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                $this->{$key} = $val;
            }
        }
    }

    public function getCursor(): array
    {
        if (empty($this->cursor_state)) {
            return [];
        }
        $decoded = json_decode($this->cursor_state, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function setCursor(array $cursor): void
    {
        $this->cursor_state = (string)json_encode($cursor, JSON_UNESCAPED_UNICODE);
    }

    public function getProgressPercentage(): int
    {
        if ($this->total_items <= 0) {
            return $this->status === 'completed' ? 100 : 0;
        }
        return (int)min(100, round(($this->processed_items / $this->total_items) * 100));
    }
}
