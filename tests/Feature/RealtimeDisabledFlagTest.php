<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Config;
use App\Notifications\BroadcastChannel;
use App\Notifications\Notification;
use App\Realtime\BroadcastManager;
use App\Realtime\DisabledBroadcastPublisher;
use PHPUnit\Framework\TestCase;

final class RealtimeDisabledFlagTest extends TestCase
{
    public function testBroadcastChannelIsNoOpWhenRealtimeIsDisabled(): void
    {
        Config::load(dirname(__DIR__, 2) . '/config');
        $features = Config::get('features', []);
        $realtimeConfig = $features['realtime'] ?? [];

        self::assertArrayHasKey('enabled', $realtimeConfig);

        $manager = new BroadcastManager(new DisabledBroadcastPublisher());
        self::assertFalse($manager->isEnabled());

        $channel = new BroadcastChannel($manager);

        $notification = new class () extends Notification {
            public function via(object $notifiable): array
            {
                return ['broadcast'];
            }
            public function toMail(object $notifiable): array
            {
                return [];
            }
            public function toDatabase(object $notifiable): array
            {
                return [];
            }
            public function toBroadcast(object $notifiable): array
            {
                return ['title' => 'Test', 'message' => 'Test'];
            }
            public function getTitle(): string
            {
                return 'Test Alert';
            }
            public function getMessage(): string
            {
                return 'This should not broadcast';
            }
        };

        $result = $channel->send(42, $notification);
        self::assertFalse($result);
    }
}
