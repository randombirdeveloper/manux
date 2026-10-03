<?php

declare(strict_types=1);

namespace App\Mail\Application\Services;

use App\Mail\Domain\Contracts\MailBlockInterface;
use App\Mail\Domain\Contracts\MailLayoutInterface;
use App\Mail\Domain\Contracts\MailPurposeInterface;
use InvalidArgumentException;

class MailRegistry
{
    private array $layouts = [];
    private array $blocks = [];
    private array $purposes = [];

    public function registerLayout(MailLayoutInterface $layout): self
    {
        $this->layouts[$layout->getIdentifier()] = $layout;
        return $this;
    }

    public function getLayout(string $id): MailLayoutInterface
    {
        if (!isset($this->layouts[$id])) {
            if (isset($this->layouts['minimal'])) {
                return $this->layouts['minimal'];
            }
            throw new InvalidArgumentException("Mail layout '{$id}' is not registered.");
        }

        return $this->layouts[$id];
    }

    public function hasLayout(string $id): bool
    {
        return isset($this->layouts[$id]);
    }

    public function getLayouts(): array
    {
        return $this->layouts;
    }

    public function registerBlock(MailBlockInterface $block): self
    {
        $this->blocks[$block->getType()] = $block;
        return $this;
    }

    public function getBlock(string $type): MailBlockInterface
    {
        if (!isset($this->blocks[$type])) {
            throw new InvalidArgumentException("Mail block '{$type}' is not registered.");
        }

        return $this->blocks[$type];
    }

    public function hasBlock(string $type): bool
    {
        return isset($this->blocks[$type]);
    }

    public function getBlocks(): array
    {
        return $this->blocks;
    }

    public function registerPurpose(MailPurposeInterface $purpose): self
    {
        $this->purposes[$purpose->getIdentifier()] = $purpose;
        return $this;
    }

    public function getPurpose(string $id): MailPurposeInterface
    {
        if (!isset($this->purposes[$id])) {
            throw new InvalidArgumentException("Mail purpose '{$id}' is not registered.");
        }

        return $this->purposes[$id];
    }

    public function hasPurpose(string $id): bool
    {
        return isset($this->purposes[$id]);
    }

    public function getPurposes(): array
    {
        return $this->purposes;
    }

    public function getBlockSchemaCatalog(): array
    {
        $catalog = [];
        foreach ($this->blocks as $type => $block) {
            $catalog[$type] = [
                'type' => $block->getType(),
                'label' => $block->getLabel(),
                'description' => $block->getDescription(),
                'icon' => $block->getIcon(),
                'schema' => $block->getFieldSchema(),
                'default_props' => $block->getDefaultProps(),
            ];
        }

        return $catalog;
    }
}
