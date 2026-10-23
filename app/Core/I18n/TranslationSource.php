<?php

declare(strict_types=1);

namespace App\Core\I18n;

final class TranslationSource
{
    private string $featureId;
    private string $locale;
    private string $group;
    private ?string $path;
    private array $data;

    public function __construct(
        string $featureId,
        string $locale,
        string $group,
        array $data = [],
        ?string $path = null
    ) {
        $this->featureId = $featureId;
        $this->locale = $locale;
        $this->group = $group;
        $this->data = $data;
        $this->path = $path;
    }

    public function getFeatureId(): string
    {
        return $this->featureId;
    }

    public function getLocale(): string
    {
        return $this->locale;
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
        if (empty($this->data) && is_string($this->path) && is_file($this->path)) {
            if (str_ends_with(strtolower($this->path), '.json')) {
                $decoded = json_decode((string)file_get_contents($this->path), true);
                $this->data = is_array($decoded) ? $decoded : [];
            } else {
                $this->data = (array)\App\Core\ConfigLoader::loadFile($this->path);
            }
        }

        return $this->data;
    }
}
