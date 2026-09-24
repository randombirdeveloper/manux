<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\EntityManager;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;

class EntityManagerUserPrivacySettingRepository implements UserPrivacySettingRepositoryInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : new EntityManager());
    }

    public function find(int $id): ?object
    {
        return $this->getByUserId($id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(UserPrivacySetting::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(UserPrivacySetting::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?object
    {
        return $this->em->findOneBy(UserPrivacySetting::class, $criteria);
    }

    public function save(object $entity): void
    {
        if ($entity instanceof UserPrivacySetting) {
            $this->upsert($entity);
        }
    }

    public function delete(object $entity): void
    {
        if ($entity instanceof UserPrivacySetting) {
            $this->em->delete($entity);
        }
    }

    public function getByUserId(int $userId): UserPrivacySetting
    {
        $setting = $this->em->findOneBy(UserPrivacySetting::class, ['user_id' => $userId]);

        if ($setting instanceof UserPrivacySetting) {
            return $setting;
        }

        $default = new UserPrivacySetting();
        $default->user_id = $userId;

        if (function_exists('app') && app()->has(\App\Settings\SettingsSchemaManager::class)) {
            $defaultPrivacy = (string)app(\App\Settings\SettingsSchemaManager::class)->getSetting('dm_default_privacy', UserPrivacySetting::PRIVACY_EVERYONE);
            if (in_array($defaultPrivacy, [UserPrivacySetting::PRIVACY_EVERYONE, UserPrivacySetting::PRIVACY_FRIENDS, UserPrivacySetting::PRIVACY_NOBODY], true)) {
                $default->dm_privacy = $defaultPrivacy;
            }
        }

        return $default;
    }

    public function upsert(UserPrivacySetting $setting): void
    {
        $setting->updated_at = date('Y-m-d H:i:s');
        $this->em->save($setting);
    }
}
