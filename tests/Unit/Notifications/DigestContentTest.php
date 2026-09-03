<?php

declare(strict_types=1);

namespace Tests\Unit\Notifications;

use App\Notifications\DigestNotification;
use App\Queue\Jobs\SendDigestJob;
use PHPUnit\Framework\TestCase;

final class DigestContentTest extends TestCase
{
    public function testDigestNotificationGeneratesSubjectAndHtmlContent(): void
    {
        $notification = new DigestNotification(
            1,
            'daily',
            [
                ['type' => 'new_reply', 'data' => ['thread_id' => 10]],
            ],
            [
                ['title' => 'Important Community Announcement'],
            ]
        );

        $mail = $notification->toMail();

        self::assertArrayHasKey('subject', $mail);
        self::assertArrayHasKey('html', $mail);
        self::assertArrayHasKey('text', $mail);
        self::assertStringContainsString('Important Community Announcement', $mail['html']);
        self::assertStringContainsString('new_reply', $mail['html']);
    }

    public function testQuietHoursSpanAcrossMidnight(): void
    {
        $jobLate = new SendDigestJob(1, 'daily', 'test@example.com', [], [], 22, 8, 23);
        self::assertTrue($jobLate->isInQuietHours());

        $jobEarly = new SendDigestJob(1, 'daily', 'test@example.com', [], [], 22, 8, 4);
        self::assertTrue($jobEarly->isInQuietHours());

        $jobDay = new SendDigestJob(1, 'daily', 'test@example.com', [], [], 22, 8, 14);
        self::assertFalse($jobDay->isInQuietHours());
    }

    public function testQuietHoursSameDay(): void
    {
        $job = new SendDigestJob(1, 'daily', 'test@example.com', [], [], 2, 6, 4);
        self::assertTrue($job->isInQuietHours());

        $jobOutside = new SendDigestJob(1, 'daily', 'test@example.com', [], [], 2, 6, 7);
        self::assertFalse($jobOutside->isInQuietHours());
    }
}
