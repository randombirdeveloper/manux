<?php

declare(strict_types=1);

namespace App\Plugins\NewsletterPlugin\Entities;

class NewsletterCampaign
{
    public ?int $id = null;
    public string $subject = '';
    public string $content = '';
    public string $target_audience = 'all';
    public ?int $target_role_id = null;
    public int $total_recipients = 0;
    public int $sent_count = 0;
    public string $status = 'completed';
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
