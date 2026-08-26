<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
class ConfigurationFilesTest extends TestCase
{
    public function testConfigFilesReturnValidArrays(): void
    {
        $base = __DIR__ . '/../../config/';

        $cors = require $base . 'cors.php';
        assert(is_array($cors), 'cors.php must return an array');
        assert(isset($cors['allowed_methods']), 'cors.php should contain allowed_methods');

        $security = require $base . 'security.php';
        assert(is_array($security), 'security.php must return an array');
        assert(isset($security['rate_limit']['max_attempts']), 'security.php should contain max_attempts');

        $tenancy = require $base . 'tenancy.php';
        assert(is_array($tenancy), 'tenancy.php must return an array');
        assert(isset($tenancy['header']), 'tenancy.php should contain header');

        $auth = require $base . 'auth.php';
        assert(is_array($auth), 'auth.php must return an array');
        assert(isset($auth['defaults']['guard']), 'auth.php should contain default guard');

        $media = require $base . 'media.php';
        assert(is_array($media), 'media.php must return an array');
        assert(isset($media['max_upload_size_mb']), 'media.php should contain max_upload_size_mb');
    }

    public function testDotEnvExampleExists(): void
    {
        $envExample = __DIR__ . '/../../.env.example';
        assert(file_exists($envExample), '.env.example file must exist');
    }
}
