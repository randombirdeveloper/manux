<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;

class PdoUserPrivacySettingRepository extends EntityManagerUserPrivacySettingRepository
{
    public function __construct(Connection|EntityStoreInterface|null $source = null)
    {
        $em = null;
        if ($source instanceof EntityStoreInterface) {
            $em = $source;
        } elseif ($source instanceof Connection) {
            $em = new EntityManager($source);
        }

        parent::__construct($em);
    }
}
