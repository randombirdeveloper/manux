<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Notifications\MailChannel;
use App\Queue\Job;

class SendEmailNotificationJob extends Job
{
    public function __construct(
        public string $toEmail,
        public string $subject,
        public string $bodyHtml
    ) {}

    public function handle(): void
    {
        $channel = new MailChannel();
        $channel->sendRaw($this->toEmail, $this->subject, $this->bodyHtml);
    }
}

