<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationVBulletin56\Rules;

use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;

final class VBulletin56PluginRuleCatalog
{
    public static function create(): PluginRuleCatalog
    {
        $catalog = new PluginRuleCatalog();

        $catalog->addRule(
            'vb5_blog',
            'forum',
            'compatible',
            90,
            ['blog', 'blog_text', 'blog_user'],
            ['blogid', 'userid', 'title']
        );

        $catalog->addRule(
            'vb5_group',
            'forum',
            'compatible',
            85,
            ['socialgroup', 'socialgroupcategory', 'socialgroupmember'],
            ['groupid', 'name', 'creatoruserid']
        );

        $catalog->addRule(
            'vb5_article',
            'threads',
            'compatible',
            90,
            ['cms_article', 'cms_node'],
            ['contentid', 'nodeid', 'author']
        );

        return $catalog;
    }
}
