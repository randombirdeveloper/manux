<?php

declare(strict_types=1);

namespace App\Application\Admin\Settings;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Role;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;

final class SettingService
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly SettingsSchemaManager $settingsSchemaManager,
        private readonly Translator $translator
    ) {}

    public function getSchema(): array
    {
        return $this->settingsSchemaManager->getSchema();
    }

    public function getRolesOptions(): array
    {
        $options = [];
        $roles = $this->entities->findBy(Role::class, [], ['id' => 'ASC']);
        foreach ($roles as $role) {
            if ($role instanceof Role) {
                $transKey = 'admin.modules.roles.' . $role->slug;
                $name = $this->translator->has($transKey) ? $this->translator->trans($transKey) : $role->name;
                $options[$role->id] = $name;
            }
        }

        return $options;
    }

    public function saveSettings(array $settingsData): void
    {
        $this->settingsSchemaManager->saveSettings($settingsData);

        $defMemberRoleId = isset($settingsData['default_member_role_id']) ? (int)$settingsData['default_member_role_id'] : null;
        $defGuestRoleId = isset($settingsData['default_guest_role_id']) ? (int)$settingsData['default_guest_role_id'] : null;
        $defBannedRoleId = isset($settingsData['default_banned_role_id']) ? (int)$settingsData['default_banned_role_id'] : null;

        $defaultRoleIds = array_filter([$defMemberRoleId, $defGuestRoleId, $defBannedRoleId]);

        if (!empty($defaultRoleIds)) {
            $this->syncDefaultRoles($defaultRoleIds);
        }
    }

    public function syncDefaultRoles(array $defaultRoleIds): void
    {
        $this->entities->transactional(function () use ($defaultRoleIds): void {
            $roles = $this->entities->findAll(Role::class);
            foreach ($roles as $role) {
                if ($role instanceof Role) {
                    $isMatch = in_array((int)$role->id, $defaultRoleIds, true);
                    if ((bool)$role->is_default !== $isMatch) {
                        $role->is_default = $isMatch;
                        $this->entities->persist($role);
                    }
                }
            }
            $this->entities->flush();
        });
    }
}
