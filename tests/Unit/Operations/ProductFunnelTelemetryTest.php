<?php

declare(strict_types=1);

namespace Tests\Unit\Operations;

use App\Modules\Operations\Domain\ProductFunnelTelemetry;
use PHPUnit\Framework\TestCase;

final class ProductFunnelTelemetryTest extends TestCase
{
    public function testConversionRatesAndCommunityHealth(): void
    {
        $counts = [
            'visitor' => 1000,
            'registration' => 120,
            'first_profile_edit' => 90,
            'first_content' => 60,
            'first_interaction' => 45,
            'retention_7d' => 36,
            'active_30d' => 24,
        ];

        $healthMetrics = [
            'dau' => 150,
            'wau' => 450,
            'mau' => 900,
            'unanswered_topic_rate' => 14.5,
            'first_response_time_minutes' => 32.0,
            'accepted_solution_rate' => 48.2,
        ];

        $telemetry = new ProductFunnelTelemetry($counts, $healthMetrics);
        $conversions = $telemetry->getConversionRates();
        $health = $telemetry->getCommunityHealth();

        self::assertSame(12.0, $conversions['visitor_to_registration']);
        self::assertSame(75.0, $conversions['registration_to_profile']);
        self::assertSame(50.0, $conversions['registration_to_first_post']);
        self::assertSame(75.0, $conversions['first_post_to_interaction']);
        self::assertSame(30.0, $conversions['retention_7d_rate']);
        self::assertSame(20.0, $conversions['retention_30d_rate']);

        self::assertSame(150, $health['dau']);
        self::assertSame(16.67, $health['stickiness_ratio']);
        self::assertSame(14.5, $health['unanswered_topic_rate']);
        self::assertSame(32.0, $health['first_response_time_minutes']);
        self::assertSame(48.2, $health['accepted_solution_rate']);

        $array = $telemetry->toArray();
        self::assertArrayHasKey('counts', $array);
        self::assertArrayHasKey('conversions', $array);
        self::assertArrayHasKey('community_health', $array);
    }
}
