<?php

declare(strict_types=1);

namespace App\Plugins\NewsletterPlugin\Entities;

use App\Domain\Enums\NewsletterCampaignStatus;

class NewsletterCampaign
{
    public ?int $id = null;
    public string $subject = '';
    public string $content = '';
    public string $target_audience = 'all';
    public ?int $target_role_id = null;
    public int $total_recipients = 0;
    public int $sent_count = 0;
    public ?int $template_version_id = null;
    public ?string $branding_snapshot_json = null;
    public int|string|NewsletterCampaignStatus $status = 3;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }

    public function setStatus(NewsletterCampaignStatus|int|string $status): void
    {
        if ($status instanceof NewsletterCampaignStatus) {
            $this->status = $status->value;
        } elseif (is_int($status)) {
            $this->status = $status;
        } else {
            $this->status = NewsletterCampaignStatus::fromLegacyString((string)$status)->value;
        }
    }

    public function getStatus(): NewsletterCampaignStatus
    {
        if ($this->status instanceof NewsletterCampaignStatus) {
            return $this->status;
        }
        return NewsletterCampaignStatus::fromValue($this->status);
    }
}
