<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repositories\PurchaseRepositoryInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabasePurchaseRepository as CanonicalDatabasePurchaseRepository;

class DatabasePurchaseRepository extends CanonicalDatabasePurchaseRepository implements PurchaseRepositoryInterface
{
}
