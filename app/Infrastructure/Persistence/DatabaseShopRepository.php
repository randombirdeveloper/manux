<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repositories\ShopRepositoryInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseShopRepository as CanonicalDatabaseShopRepository;

class DatabaseShopRepository extends CanonicalDatabaseShopRepository implements ShopRepositoryInterface
{
}
