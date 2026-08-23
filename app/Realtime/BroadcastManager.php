<?php

declare(strict_types=1);

namespace App\Realtime;

use App\Events\Hook;

class BroadcastManager
{
    private MercureDriver $mercure;

    public function __construct(?MercureDriver $mercure = null)
    {
        $this->mercure = $mercure ?? new MercureDriver();
    }

    public function publish(string $topic, array $data): bool
    {
        Hook::doAction('broadcast.before_publish', $topic, $data);
        return $this->mercure->publish($topic, $data);
    }
}
