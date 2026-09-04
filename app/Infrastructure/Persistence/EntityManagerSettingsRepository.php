<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\SystemSetting;
use App\Domain\Repositories\SettingsRepositoryInterface as LegacySettingsRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;

class EntityManagerSettingsRepository implements SettingsRepositoryInterface, LegacySettingsRepositoryInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : new \App\Database\EntityManager());
    }

    public function find(int $id): ?object
    {
        return null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(SystemSetting::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(SystemSetting::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?SystemSetting
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function findByKey(string $keyName): ?SystemSetting
    {
        return $this->findOneBy(['key_name' => $keyName]);
    }

    public function upsert(string $keyName, string $value): void
    {
        $existing = $this->findByKey($keyName);
        if ($existing !== null) {
            $existing->value_text = $value;
            $existing->updated_at = date('Y-m-d H:i:s');
            $this->save($existing);
            return;
        }

        $setting = new SystemSetting();
        $setting->key_name = $keyName;
        $setting->value_text = $value;
        $this->em->persist($setting);
        $this->em->flush();
    }

    public function allAsMap(): array
    {
        $settings = $this->findAll();
        $map = [];
        foreach ($settings as $setting) {
            $map[$setting->key_name] = $setting->value_text;
        }
        return $map;
    }
}
