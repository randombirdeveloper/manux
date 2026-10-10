<?php

declare(strict_types=1);

namespace App\Events;

final class ModerationActionEvent
{
    public function __construct(
        public readonly string $action,
        public readonly string $targetType,
        public readonly int|string $targetId,
        public readonly int|string $moderatorId,
        public readonly string $reason = '',
        public readonly ?string $occurredAt = null,
        public readonly array $extraData = []
    ) {
    }

    public function toArray(): array
    {
        return [
            'action' => $this->action,
            'target_type' => $this->targetType,
            'target_id' => $this->targetId,
            'moderator_id' => $this->moderatorId,
            'reason' => $this->reason,
            'occurred_at' => $this->occurredAt ?? date('Y-m-d H:i:s'),
            'extra_data' => $this->extraData,
        ];
    }
}
