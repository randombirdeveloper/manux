<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationXenForo\Rules;

use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;

final class XenForoPluginRuleCatalog
{
    public static function create(): PluginRuleCatalog
    {
        $catalog = new PluginRuleCatalog();

        $catalog->addRule(
            'xf_resource_manager',
            'attachments',
            'compatible',
            95,
            ['xf_resource', 'xf_resource_version', 'xf_resource_rating'],
            ['resource_id', 'title', 'user_id', 'file_count']
        );

        $catalog->addRule(
            'xf_media_gallery',
            'attachments',
            'compatible',
            90,
            ['xf_mg_media_item', 'xf_mg_album'],
            ['media_id', 'user_id', 'media_tag']
        );

        $catalog->addRule(
            'xf_bookmarks',
            'subscriptions',
            'exact',
            95,
            ['xf_bookmark_item'],
            ['bookmark_id', 'user_id', 'content_type', 'content_id']
        );

        $catalog->addRule(
            'xf_profile_posts',
            'direct_messages',
            'compatible',
            85,
            ['xf_profile_post', 'xf_profile_post_comment'],
            ['profile_post_id', 'profile_user_id', 'user_id', 'message']
        );

        return $catalog;
    }
}
