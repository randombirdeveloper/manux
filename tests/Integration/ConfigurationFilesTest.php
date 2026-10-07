<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

class ConfigurationFilesTest extends TestCase
{
    public function testConfigFilesReturnValidArrays(): void
    {
        $base = __DIR__ . '/../../config/';

        $cors = \App\Core\FileLoader::load('config.cors');
        $this->assertTrue(is_array($cors), 'cors.php must return an array');
        $this->assertTrue(isset($cors['allowed_methods']), 'cors.php should contain allowed_methods');

        $security = \App\Core\FileLoader::load('config.security');
        $this->assertTrue(is_array($security), 'security.php must return an array');
        $this->assertTrue(isset($security['rate_limit']['max_attempts']), 'security.php should contain max_attempts');

        $tenancy = \App\Core\FileLoader::load('config.tenancy');
        $this->assertTrue(is_array($tenancy), 'tenancy.php must return an array');
        $this->assertTrue(isset($tenancy['header']), 'tenancy.php should contain header');

        $auth = \App\Core\FileLoader::load('config.auth');
        $this->assertTrue(is_array($auth), 'auth.php must return an array');
        $this->assertTrue(isset($auth['defaults']['guard']), 'auth.php should contain default guard');

        $media = \App\Core\FileLoader::load('config.media');
        $this->assertTrue(is_array($media), 'media.php must return an array');
        $this->assertTrue(isset($media['max_upload_size_mb']), 'media.php should contain max_upload_size_mb');
    }

    public function testDotEnvExampleExists(): void
    {
        $envExample = __DIR__ . '/../../.env.example';
        $this->assertTrue(file_exists($envExample), '.env.example file must exist');
    }
}
