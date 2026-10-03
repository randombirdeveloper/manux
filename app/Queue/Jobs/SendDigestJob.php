<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;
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

        $sender = function_exists('app') && app()->has(TemplatedMailSenderInterface::class)
            ? app(TemplatedMailSenderInterface::class)
            : null;

        if ($sender !== null) {
            $sender->send('digest', $this->toEmail, [
                'frequency' => $this->frequency,
                'notifications_count' => count($this->notifications),
                'threads_count' => count($this->threads),
                'summary_html' => (string)($mailData['html'] ?? ''),
                'forum_url' => function_exists('url') ? url('') : '',
                'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
            ], function_exists('current_locale') ? current_locale() : 'tr');
        } else {
            app(MailerInterface::class)->send($this->toEmail, $mailData['subject'], $mailData['html']);
        }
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
