<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

use App\Plugins\MyAnimeListPlugin\Entities\MalProfile;

interface MalProfileRepositoryInterface
{
    public function findByUserId(int $userId): ?MalProfile;

    public function save(MalProfile $profile): void;

    public function delete(MalProfile $profile): void;
}
