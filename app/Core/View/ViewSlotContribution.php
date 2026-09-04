<?php

declare(strict_types=1);

namespace App\Core\View;

final class ViewSlotContribution
{
    private string $slot;
    private string $pluginId;
    private mixed $contentCallback;
    private int $priority;

    public function __construct(
        string $slot,
        string $pluginId,
        mixed $contentCallback,
        int $priority = 100
    ) {
        $this->slot = $slot;
        $this->pluginId = $pluginId;
        $this->contentCallback = $contentCallback;
        $this->priority = $priority;
    }

    public function getSlot(): string
    {
        return $this->slot;
    }

    public function getPluginId(): string
    {
        return $this->pluginId;
    }

    public function render(): string
    {
        if (is_callable($this->contentCallback)) {
            return (string)call_user_func($this->contentCallback);
        }

        return (string)$this->contentCallback;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }
}
