<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Config;

class ConfigSystemTest extends TestCase
{
    public function testConfigLoadAndDotNotationAccess(): void
    {
        Config::load(__DIR__ . '/../../config');

        $driver = Config::get('media.driver', 'default_driver');
        $this->assertTrue(!empty($driver), 'Config get media.driver should return value');

        $maxAttempts = Config::get('security.rate_limit.max_attempts');
        $this->assertTrue($maxAttempts === 60, 'Dot notation nested config value match');

        Config::set('custom.feature.flag', true);
        $this->assertTrue(Config::get('custom.feature.flag') === true, 'Config set value match');

        $this->assertTrue(config('security.rate_limit.max_attempts') === 60, 'Global config() helper match');
    }
}
