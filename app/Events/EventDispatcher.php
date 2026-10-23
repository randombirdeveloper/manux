<?php

declare(strict_types=1);

namespace App\Events;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\StoppableEventInterface;

class EventDispatcher implements EventDispatcherInterface
{
    private array $listeners = [];

    public function listen(string $eventClass, callable $listener): void
    {
        $this->listeners[$eventClass][] = $listener;
    }

    public function dispatch(object $event): object
    {
        $eventClass = get_class($event);

        if (!isset($this->listeners[$eventClass])) {
            return $event;
        }

        foreach ($this->listeners[$eventClass] as $listener) {
            if ($event instanceof StoppableEventInterface && $event->isPropagationStopped()) {
                break;
            }

            \App\Core\Isolation\PluginExecutionSandbox::executeListener(
                $eventClass,
                static function () use ($listener, $event): void {
                    if ($listener instanceof AsyncListenerInterface) {
                        $listener->queue($event);
                    } else {
                        $listener($event);
                    }
                }
            );
        }

        return $event;
    }
}
