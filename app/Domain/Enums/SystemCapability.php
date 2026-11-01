<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use Framework\Contracts\Security\PermissionKeyInterface;
use App\Domain\Attributes\PermissionMetadata;

enum SystemCapability: string implements PermissionKeyInterface
{
    #[PermissionMetadata(group: 'system', labelKey: 'permissions.system.root', defaultRoles: ['super_admin'], isPermanent: true)]
    case ROOT = 'system.root';

    #[PermissionMetadata(group: 'system', labelKey: 'permissions.system.protected', defaultRoles: ['super_admin'], isPermanent: true)]
    case PROTECTED = 'system.protected';

    #[PermissionMetadata(group: 'system', labelKey: 'permissions.system.admin_access', defaultRoles: ['super_admin', 'administrator'], legacyAliases: ['admin.access', 'admin.dashboard'])]
    case ADMIN_ACCESS = 'system.admin_access';

    #[PermissionMetadata(group: 'system', labelKey: 'permissions.system.logs', defaultRoles: ['super_admin', 'administrator'])]
    case LOGS = 'system.logs';

    #[PermissionMetadata(group: 'system', labelKey: 'permissions.system.backups', defaultRoles: ['super_admin', 'administrator'])]
    case BACKUPS = 'system.backups';

    #[PermissionMetadata(group: 'system', labelKey: 'permissions.system.settings_view', defaultRoles: ['super_admin', 'administrator'], legacyAliases: ['admin.settings', 'system.settings', 'system.settings_view'])]
    case SETTINGS_VIEW = 'settings.view';

    #[PermissionMetadata(group: 'system', labelKey: 'permissions.system.settings_edit', defaultRoles: ['super_admin', 'administrator'], legacyAliases: ['system.settings_edit'])]
    case MANAGE_SETTINGS = 'settings.edit';

    #[PermissionMetadata(group: 'system', labelKey: 'permissions.system.migration_manage', defaultRoles: ['super_admin', 'administrator'])]
    case MIGRATION_MANAGE = 'migration.manage';

    #[PermissionMetadata(group: 'appearance', labelKey: 'permissions.theme.view', defaultRoles: ['super_admin', 'administrator'])]
    case THEME_VIEW = 'theme.view';

    #[PermissionMetadata(group: 'appearance', labelKey: 'permissions.theme.customize', defaultRoles: ['super_admin', 'administrator'], legacyAliases: ['admin.themes'])]
    case MANAGE_THEMES = 'theme.customize';

    #[PermissionMetadata(group: 'appearance', labelKey: 'permissions.theme.install', defaultRoles: ['super_admin', 'administrator'])]
    case THEME_INSTALL = 'theme.install';

    #[PermissionMetadata(group: 'appearance', labelKey: 'permissions.theme.pagebuilder_use', defaultRoles: ['super_admin', 'administrator'], legacyAliases: ['admin.builder'])]
    case PAGEBUILDER_USE = 'theme.pagebuilder.use';

    #[PermissionMetadata(group: 'appearance', labelKey: 'permissions.theme.pagebuilder_publish', defaultRoles: ['super_admin', 'administrator'])]
    case PAGEBUILDER_PUBLISH = 'theme.pagebuilder.publish';

    #[PermissionMetadata(group: 'appearance', labelKey: 'permissions.plugin.view', defaultRoles: ['super_admin', 'administrator'])]
    case PLUGIN_VIEW = 'plugin.view';

    #[PermissionMetadata(group: 'appearance', labelKey: 'permissions.plugin.manage', defaultRoles: ['super_admin', 'administrator'], legacyAliases: ['admin.plugins'])]
    case MANAGE_PLUGINS = 'plugin.manage';

    #[PermissionMetadata(group: 'languages', labelKey: 'permissions.language.view', defaultRoles: ['super_admin', 'administrator'])]
    case LANGUAGE_VIEW = 'language.view';

    #[PermissionMetadata(group: 'languages', labelKey: 'permissions.language.edit', defaultRoles: ['super_admin', 'administrator'], legacyAliases: ['admin.languages'])]
    case MANAGE_LANGUAGES = 'language.edit';

    #[PermissionMetadata(group: 'categories', labelKey: 'permissions.category.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case CATEGORY_VIEW = 'category.view';

    #[PermissionMetadata(group: 'categories', labelKey: 'permissions.category.create', defaultRoles: ['super_admin', 'administrator'], legacyAliases: ['admin.categories'])]
    case CATEGORY_CREATE = 'category.create';

    #[PermissionMetadata(group: 'categories', labelKey: 'permissions.category.edit', defaultRoles: ['super_admin', 'administrator'])]
    case CATEGORY_EDIT = 'category.edit';

    #[PermissionMetadata(group: 'categories', labelKey: 'permissions.category.delete', defaultRoles: ['super_admin', 'administrator'])]
    case CATEGORY_DELETE = 'category.delete';

    #[PermissionMetadata(group: 'categories', labelKey: 'permissions.category.manage', defaultRoles: ['super_admin', 'administrator'], isCompound: true, implies: ['category.create', 'category.edit', 'category.delete'])]
    case CATEGORY_MANAGE = 'category.manage';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.thread.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case THREAD_VIEW = 'thread.view';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.thread.create', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case THREAD_CREATE = 'thread.create';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.thread.edit', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case THREAD_EDIT = 'thread.edit';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.thread.edit_any', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case THREAD_EDIT_ANY = 'thread.edit_any';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.thread.delete', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case THREAD_DELETE = 'thread.delete';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.thread.delete_any', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case THREAD_DELETE_ANY = 'thread.delete_any';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.thread.lock', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case THREAD_LOCK = 'thread.lock';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.thread.pin', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case THREAD_PIN = 'thread.pin';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.thread.manage', defaultRoles: ['super_admin', 'administrator', 'moderator'], isCompound: true, implies: ['thread.edit_any', 'thread.delete_any', 'moderation.act', 'system.admin_access'], legacyAliases: ['admin.topics'])]
    case THREAD_MANAGE = 'thread.manage';

    #[PermissionMetadata(group: 'posts', labelKey: 'permissions.post.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case POST_VIEW = 'post.view';

    #[PermissionMetadata(group: 'posts', labelKey: 'permissions.post.create', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case POST_CREATE = 'post.create';

    #[PermissionMetadata(group: 'posts', labelKey: 'permissions.post.edit', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case POST_EDIT = 'post.edit';

    #[PermissionMetadata(group: 'posts', labelKey: 'permissions.post.edit_any', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case POST_EDIT_ANY = 'post.edit_any';

    #[PermissionMetadata(group: 'posts', labelKey: 'permissions.post.delete', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case POST_DELETE = 'post.delete';

    #[PermissionMetadata(group: 'posts', labelKey: 'permissions.post.delete_any', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case POST_DELETE_ANY = 'post.delete_any';

    #[PermissionMetadata(group: 'posts', labelKey: 'permissions.post.react', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case POST_REACT = 'post.react';

    #[PermissionMetadata(group: 'members', labelKey: 'permissions.member.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case MEMBER_VIEW = 'member.view';

    #[PermissionMetadata(group: 'members', labelKey: 'permissions.member.create', defaultRoles: ['super_admin', 'administrator'], legacyAliases: ['admin.members'])]
    case MEMBER_CREATE = 'member.create';

    #[PermissionMetadata(group: 'members', labelKey: 'permissions.member.edit', defaultRoles: ['super_admin', 'administrator'])]
    case MEMBER_EDIT = 'member.edit';

    #[PermissionMetadata(group: 'members', labelKey: 'permissions.member.delete', defaultRoles: ['super_admin', 'administrator'])]
    case MEMBER_DELETE = 'member.delete';

    #[PermissionMetadata(group: 'members', labelKey: 'permissions.member.edit_role', defaultRoles: ['super_admin', 'administrator'])]
    case MEMBER_EDIT_ROLE = 'member.edit_role';

    #[PermissionMetadata(group: 'roles', labelKey: 'permissions.role.view', defaultRoles: ['super_admin', 'administrator'])]
    case ROLE_VIEW = 'role.view';

    #[PermissionMetadata(group: 'roles', labelKey: 'permissions.role.create', defaultRoles: ['super_admin', 'administrator'])]
    case ROLE_CREATE = 'role.create';

    #[PermissionMetadata(group: 'roles', labelKey: 'permissions.role.edit', defaultRoles: ['super_admin', 'administrator'], legacyAliases: ['admin.roles'])]
    case MANAGE_ROLES = 'role.edit';

    #[PermissionMetadata(group: 'roles', labelKey: 'permissions.role.delete', defaultRoles: ['super_admin', 'administrator'])]
    case ROLE_DELETE = 'role.delete';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.view', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_VIEW = 'moderation.view';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.act', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATE_ALL = 'moderation.act';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.ban', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_BAN = 'moderation.ban';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.view_audit', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_VIEW_AUDIT = 'moderation.view_audit';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.review', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case REVIEW_MODERATION = 'moderation.review';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.panel_access', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_PANEL_ACCESS = 'moderation.panel_access';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.global', defaultRoles: ['super_admin', 'administrator'])]
    case MODERATION_GLOBAL = 'moderation.global';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.move_thread', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_MOVE_THREAD = 'moderation.move_thread';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.edit_thread', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_EDIT_THREAD = 'moderation.edit_thread';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.delete_thread', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_DELETE_THREAD = 'moderation.delete_thread';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.edit_post', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_EDIT_POST = 'moderation.edit_post';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.delete_post', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_DELETE_POST = 'moderation.delete_post';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.ban_site', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_BAN_SITE = 'moderation.ban_site';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.ban_category', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_BAN_CATEGORY = 'moderation.ban_category';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.warn_user', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case MODERATION_WARN_USER = 'moderation.warn_user';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.pm_send', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'], legacyAliases: ['admin.private_messages'])]
    case PM_SEND = 'pm.send';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.pm_view_all', defaultRoles: ['super_admin', 'administrator'])]
    case PM_VIEW_ALL = 'pm.view_all';

    #[PermissionMetadata(group: 'moderation', labelKey: 'permissions.moderation.pm_audit', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case PM_AUDIT = 'moderation.pm_audit';

    #[PermissionMetadata(group: 'profile', labelKey: 'permissions.profile.upload_avatar', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case PROFILE_UPLOAD_AVATAR = 'profile.upload_avatar';

    #[PermissionMetadata(group: 'profile', labelKey: 'permissions.profile.upload_cover', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case PROFILE_UPLOAD_COVER = 'profile.upload_cover';

    #[PermissionMetadata(group: 'profile', labelKey: 'permissions.profile.view_private', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case PROFILES_VIEW_PRIVATE = 'profiles.view_private';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.feed.discover_view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'], legacyAliases: ['feed.discover.view'])]
    case FEED_DISCOVER_VIEW = 'feed.discover.view';

    #[PermissionMetadata(group: 'communities', labelKey: 'permissions.clubs.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case CLUBS_VIEW = 'clubs.view';

    #[PermissionMetadata(group: 'communities', labelKey: 'permissions.clubs.create', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case CLUBS_CREATE = 'clubs.create';

    #[PermissionMetadata(group: 'communities', labelKey: 'permissions.clubs.manage', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case CLUBS_MANAGE = 'clubs.manage';

    #[PermissionMetadata(group: 'communities', labelKey: 'permissions.clubs.review', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case CLUBS_REVIEW = 'clubs.review';

    #[PermissionMetadata(group: 'knowledge', labelKey: 'permissions.knowledge.view', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member', 'guest'])]
    case KNOWLEDGE_VIEW = 'knowledge.view';

    #[PermissionMetadata(group: 'knowledge', labelKey: 'permissions.knowledge.create', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case KNOWLEDGE_CREATE = 'knowledge.create';

    #[PermissionMetadata(group: 'knowledge', labelKey: 'permissions.knowledge.manage', defaultRoles: ['super_admin', 'administrator', 'moderator'])]
    case KNOWLEDGE_MANAGE = 'knowledge.manage';

    #[PermissionMetadata(group: 'threads', labelKey: 'permissions.tags.create', defaultRoles: ['super_admin', 'administrator', 'moderator', 'vip', 'member'])]
    case TAGS_CREATE = 'tags.create';

    public function key(): string
    {
        return $this->value;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromString(string $capability): ?self
    {
        return self::tryFrom($capability);
    }
}
