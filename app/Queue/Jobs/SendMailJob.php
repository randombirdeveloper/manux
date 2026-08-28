<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Notifications\Drivers\SmtpMailer;
use App\Notifications\MailerInterface;
use App\Queue\Job;

class SendMailJob extends Job
{
    public function __construct(
        public string $to,
        public string $subject,
        public string $body,
        public array $headers = []
    ) {
    }

    public function handle(): void
    {
        
        $mailer = new SmtpMailer();
        $mailer->send($this->to, $this->subject, $this->body, $this->headers);
    }
}
