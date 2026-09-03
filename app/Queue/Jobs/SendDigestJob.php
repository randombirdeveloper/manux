<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Notifications\DigestNotification;
use App\Notifications\MailerInterface;
use App\Queue\Job;

class SendDigestJob extends Job
{
    public function __construct(
        public int $userId,
        public string $frequency,
        public string $toEmail,
        public array $notifications = [],
        public array $threads = [],
        public ?int $quietHoursStart = null,
        public ?int $quietHoursEnd = null,
        public ?int $currentHour = null
    ) {
    }

    public function handle(): void
    {
        if ($this->isInQuietHours()) {
            return;
        }

        if (empty($this->notifications) && empty($this->threads)) {
            return;
        }

        $notification = new DigestNotification($this->userId, $this->frequency, $this->notifications, $this->threads);
        $mailData = $notification->toMail();

        app(MailerInterface::class)->send($this->toEmail, $mailData['subject'], $mailData['html']);
    }

    public function isInQuietHours(): bool
    {
        if ($this->quietHoursStart === null || $this->quietHoursEnd === null) {
            return false;
        }

        $hour = $this->currentHour ?? (int)date('G');

        if ($this->quietHoursStart <= $this->quietHoursEnd) {
            return $hour >= $this->quietHoursStart && $hour < $this->quietHoursEnd;
        }

        return $hour >= $this->quietHoursStart || $hour < $this->quietHoursEnd;
    }
}
