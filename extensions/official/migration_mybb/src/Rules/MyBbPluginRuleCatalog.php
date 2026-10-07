<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationMyBb\Rules;

use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;

final class MyBbPluginRuleCatalog
{
    public static function create(): PluginRuleCatalog
    {
        $catalog = new PluginRuleCatalog();

        $catalog->addRule(
            'dvz_mentions',
            'direct_message',
            'compatible',
            90,
            ['mybb_mentions', 'mentions'],
            ['mid', 'uid', 'tid', 'pid']
        );

        $catalog->addRule(
            'thankyoulike',
            'reactions',
            'exact',
            95,
            ['mybb_thx', 'thx', 'thankyoulike'],
            ['tid', 'pid', 'uid']
        );

        $catalog->addRule(
            'myalerts',
            'messaging',
            'compatible',
            85,
            ['mybb_alerts', 'alerts'],
            ['id', 'uid', 'unread', 'content']
        );

        $catalog->addRule(
            'ougc_awards',
            'badge',
            'exact',
            90,
            ['mybb_ougc_awards', 'ougc_awards'],
            ['aid', 'name', 'description']
        );

        return $catalog;
    }
}
