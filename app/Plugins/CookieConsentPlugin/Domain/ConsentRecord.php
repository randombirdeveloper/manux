<?php

declare(strict_types=1);

namespace App\Plugins\CookieConsentPlugin\Domain;

final class ConsentRecord
{
    public function __construct(
        public string $tenantId = 'default',
        public string $consentToken = '',
        public ?int $userId = null,
        public string $ipHash = '',
        public string $userAgent = '',
        public string $policyVersion = '1.0',
        public bool $necessary = true,
        public bool $functional = false,
        public bool $analytics = false,
        public bool $marketing = false,
        public string $decisionMode = 'custom',
        public ?int $id = null,
        public ?string $createdAt = null,
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'consent_token' => $this->consentToken,
            'user_id' => $this->userId,
            'ip_hash' => $this->ipHash,
            'user_agent' => $this->userAgent,
            'policy_version' => $this->policyVersion,
            'necessary' => $this->necessary,
            'functional' => $this->functional,
            'analytics' => $this->analytics,
            'marketing' => $this->marketing,
            'decision_mode' => $this->decisionMode,
            'created_at' => $this->createdAt,
        ];
    }
}
