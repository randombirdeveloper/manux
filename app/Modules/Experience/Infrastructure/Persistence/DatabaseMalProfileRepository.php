<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\EntityManager;
use App\Modules\Experience\Domain\Repository\MalProfileRepositoryInterface;
use App\Plugins\MyAnimeListPlugin\Entities\MalProfile;

final class DatabaseMalProfileRepository implements MalProfileRepositoryInterface
{
    private readonly EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : new EntityManager());
    }

    public function findByUserId(int $userId): ?MalProfile
    {
        $res = $this->em->findOneBy(MalProfile::class, ['user_id' => $userId]);
        return $res instanceof MalProfile ? $res : null;
    }

    public function save(MalProfile $profile): void
    {
        $this->em->persist($profile);
        $this->em->flush();
    }

    public function delete(MalProfile $profile): void
    {
        $this->em->delete($profile);
        $this->em->flush();
    }
}
