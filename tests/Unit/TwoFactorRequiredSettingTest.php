<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Settings\SettingsSchemaManager;

class TwoFactorRequiredSettingTest extends TestCase
{
    public function testTwoFactorRequiredSettingSchemaAndToggle(): void
    {
        $manager = new SettingsSchemaManager();
        $schema = $manager->getSchema();

        $this->assertArrayHasKey('two_factor_required', $schema);
        $this->assertEquals('boolean', $schema['two_factor_required']['type']);
        $this->assertFalse($schema['two_factor_required']['default']);

        $manager->updateSetting('two_factor_required', true);
        $this->assertTrue((bool)$manager->getSetting('two_factor_required'));

        $manager->updateSetting('two_factor_required', false);
        $this->assertFalse((bool)$manager->getSetting('two_factor_required'));
    }
}
