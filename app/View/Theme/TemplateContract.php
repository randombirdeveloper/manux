<?php

declare(strict_types=1);

namespace App\View\Theme;

use JsonSerializable;

final readonly class TemplateContract implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $scope = 'forum',
        public string $version = ThemeManifest::API_VERSION,
        public array $requiredProps = [],
        public array $optionalProps = [],
        public array $slots = [],
        public array $sampleData = []
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'scope' => $this->scope,
            'version' => $this->version,
            'requiredProps' => $this->requiredProps,
            'optionalProps' => $this->optionalProps,
            'slots' => $this->slots,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
