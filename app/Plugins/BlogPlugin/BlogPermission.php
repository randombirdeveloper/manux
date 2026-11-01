<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin;

use Framework\Contracts\Security\PermissionKeyInterface;
use App\Domain\Attributes\PermissionMetadata;

enum BlogPermission: string implements PermissionKeyInterface
{
    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case VIEW = 'blog.view';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.create', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'], legacyAliases: ['blog.posts.create'])]
    case CREATE = 'blog.create';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.edit', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'], legacyAliases: ['blog.posts.edit_own'])]
    case EDIT = 'blog.edit';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.edit_any', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case EDIT_ANY = 'blog.edit_any';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.publish', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case PUBLISH = 'blog.publish';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.delete', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case DELETE = 'blog.delete';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.delete_any', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case DELETE_ANY = 'blog.delete_any';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.comment', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case COMMENT = 'blog.comment';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.moderate_comments', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATE_COMMENTS = 'blog.moderate_comments';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.manage_categories', defaultRoles: ['super_admin', 'administrator'])]
    case MANAGE_CATEGORIES = 'blog.manage_categories';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.manage_tags', defaultRoles: ['super_admin', 'administrator'])]
    case MANAGE_TAGS = 'blog.manage_tags';

    #[PermissionMetadata(group: 'blog', labelKey: 'permissions.blog.manage_settings', defaultRoles: ['super_admin', 'administrator'])]
    case MANAGE_SETTINGS = 'blog.manage_settings';

    public function key(): string
    {
        return $this->value;
    }
}
