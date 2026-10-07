<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationVBulletin34\Rules;

use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;

final class VBulletin34PluginRuleCatalog
{
    public static function create(): PluginRuleCatalog
    {
        $catalog = new PluginRuleCatalog();

        $catalog->addRule(
            'dbtech_thanks',
            'reactions',
            'exact',
            95,
            ['dbtech_thanks_entry', 'dbtech_thanks_statistics'],
            ['varname', 'userid', 'contentid']
        );

        $catalog->addRule(
            'vbseo',
            'branding',
            'compatible',
            90,
            ['vbseo_custom_templates', 'vbseo_likes'],
            ['id', 'url', 'redirect']
        );

        $catalog->addRule(
            'vbshout',
            'direct_messages',
            'compatible',
            80,
            ['dbtech_vbshout_shout'],
            ['shoutid', 'userid', 'message']
        );

        return $catalog;
    }
}
