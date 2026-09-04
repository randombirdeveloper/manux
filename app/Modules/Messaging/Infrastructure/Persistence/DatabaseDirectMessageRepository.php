<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Infrastructure\Persistence;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Database\Connection;
use App\Infrastructure\Services\DefaultDirectMessageManager;
use App\Modules\Messaging\Domain\Repository\DirectMessageRepositoryInterface;

class DatabaseDirectMessageRepository extends DefaultDirectMessageManager implements DirectMessageRepositoryInterface, DirectMessageManagerInterface
{
    public function __construct(?Connection $connection = null, ?RealtimeStreamProviderInterface $streamProvider = null)
    {
        parent::__construct($connection, $streamProvider);
    }
}
