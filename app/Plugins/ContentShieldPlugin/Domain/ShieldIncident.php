<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Domain;

final class ShieldIncident
{
    public function __construct(
        public ?int $id = null,
        public string $tenantId = 'default',
        public string $contentType = 'post',
        public int $contentId = 0,
        public ?int $userId = null,
        public ?int $matchedRuleId = null,
        public string $matchedWord = '',
        public string $originalSnippet = '',
        public string $actionTaken = 'warning_card',
        public string $status = 'pending',
        public string $createdAt = ''
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'content_type' => $this->contentType,
            'content_id' => $this->contentId,
            'user_id' => $this->userId,
            'matched_rule_id' => $this->matchedRuleId,
            'matched_word' => $this->matchedWord,
            'original_snippet' => $this->originalSnippet,
            'action_taken' => $this->actionTaken,
            'status' => $this->status,
            'created_at' => $this->createdAt,
        ];
    }
}
