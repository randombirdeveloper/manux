<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin;

use Framework\Contracts\Security\PermissionKeyInterface;
use App\Domain\Attributes\PermissionMetadata;

enum MediaLibraryPermission: string implements PermissionKeyInterface
{
    #[PermissionMetadata(group: 'media', labelKey: 'permissions.media.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case MEDIA_VIEW = 'media.view';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.media.search', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case MEDIA_SEARCH = 'media.search';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.media.manage', defaultRoles: ['super_admin', 'administrator'])]
    case MEDIA_MANAGE = 'media.manage';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.library.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case LIBRARY_VIEW = 'library.view';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.library.manage', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case LIBRARY_MANAGE = 'library.manage';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.library.view_private', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case LIBRARY_VIEW_PRIVATE = 'library.view_private';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.custom_lists.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case CUSTOM_LISTS_VIEW = 'custom_lists.view';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.custom_lists.manage', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case CUSTOM_LISTS_MANAGE = 'custom_lists.manage';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.custom_lists.view_private', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case CUSTOM_LISTS_VIEW_PRIVATE = 'custom_lists.view_private';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.tier_lists.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case TIER_LISTS_VIEW = 'tier_lists.view';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.tier_lists.manage', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case TIER_LISTS_MANAGE = 'tier_lists.manage';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.tier_lists.view_private', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case TIER_LISTS_VIEW_PRIVATE = 'tier_lists.view_private';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.tier_templates.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case TIER_TEMPLATES_VIEW = 'tier_templates.view';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.tier_templates.manage', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case TIER_TEMPLATES_MANAGE = 'tier_templates.manage';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.tier_templates.review', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case TIER_TEMPLATES_REVIEW = 'tier_templates.review';

    #[PermissionMetadata(group: 'media', labelKey: 'permissions.media_lists.like', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case MEDIA_LISTS_LIKE = 'media_lists.like';

    public function key(): string
    {
        return $this->value;
    }
}
