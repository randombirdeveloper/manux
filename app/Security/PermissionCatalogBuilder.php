<?php

declare(strict_types=1);

namespace App\Security;

use App\I18n\Translator;

final class PermissionCatalogBuilder
{
    public static function build(array $definitions, array $dynamicGroups, ?string $locale = null, ?Translator $translator = null): array
    {
        $trans = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator($locale ?? 'en'));

        $groupOrder = [
            'threads' => 'permissions.groups.threads',
            'posts' => 'permissions.groups.posts',
            'categories' => 'permissions.groups.categories',
            'members' => 'permissions.groups.members',
            'roles' => 'permissions.groups.roles',
            'appearance' => 'permissions.groups.themes',
            'languages' => 'permissions.groups.languages',
            'moderation' => 'permissions.groups.moderation',
            'system' => 'permissions.groups.system',
            'profile' => 'permissions.groups.profile',
            'communities' => 'permissions.groups.communities',
            'knowledge' => 'permissions.groups.knowledge',
            'blog' => 'permissions.groups.blog',
            'media' => 'permissions.groups.media',
        ];

        $catalog = [];
        foreach ($groupOrder as $groupKey => $titleKey) {
            $title = $trans->trans($titleKey, [], $locale);
            if ($title === $titleKey) {
                $title = ucfirst($groupKey);
            }
            $catalog[$groupKey] = [
                'title' => $title,
                'permissions' => [],
            ];
        }

        foreach ($definitions as $slug => $def) {
            $group = $def->group;
            if (!isset($catalog[$group])) {
                $groupTitleKey = "permissions.groups.{$group}";
                $translatedGroupTitle = $trans->trans($groupTitleKey, [], $locale);
                $catalog[$group] = [
                    'title' => $translatedGroupTitle !== $groupTitleKey ? $translatedGroupTitle : ucfirst($group),
                    'permissions' => [],
                ];
            }

            $labelKey = $def->labelKey;
            $translatedLabel = $trans->trans($labelKey, [], $locale);
            if ($translatedLabel === $labelKey) {
                $translatedLabel = ucfirst(str_replace(['.', '_'], ' ', (string)$slug));
            }

            $catalog[$group]['permissions'][(string)$slug] = $translatedLabel;
        }

        foreach ($dynamicGroups as $groupKey => $groupData) {
            if (!isset($catalog[$groupKey])) {
                $catalog[$groupKey] = [
                    'title' => (string)($groupData['title'] ?? ucfirst((string)$groupKey)),
                    'permissions' => [],
                ];
            }
            foreach ((array)($groupData['permissions'] ?? []) as $slug => $label) {
                $catalog[$groupKey]['permissions'][(string)$slug] = (string)$label;
            }
        }

        return array_filter($catalog, fn (array $grp): bool => !empty($grp['permissions']));
    }
}
