<?php

declare(strict_types=1);

namespace App\Core\I18n;

final class UniversalSource
{
    private string $featureId;
    private string $group;
    private ?string $path;
    private array $data;

    public function __construct(
        string $featureId,
        string $group,
        array $data = [],
        ?string $path = null
    ) {
        $this->featureId = $featureId;
        $this->group = $group;
        $this->data = $data;
        $this->path = $path;
    }

    public function getFeatureId(): string
    {
        return $this->featureId;
    }

    public function getGroup(): string
    {
        return $this->group;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function getData(): array
    {
        if (empty($this->data) && is_string($this->path)) {
            $this->data = (array)\App\Core\ConfigLoader::loadFile($this->path);
        }

        return $this->data;
    }
}
