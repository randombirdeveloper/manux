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
        assert(!empty($driver), 'Config get media.driver should return value');

        $maxAttempts = Config::get('security.rate_limit.max_attempts');
        assert($maxAttempts === 60, 'Dot notation nested config value match');

        Config::set('custom.feature.flag', true);
        assert(Config::get('custom.feature.flag') === true, 'Config set value match');

        assert(config('security.rate_limit.max_attempts') === 60, 'Global config() helper match');
    }
}
