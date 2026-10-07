<?php

declare(strict_types=1);

namespace App\View\ViewModels\Common;

final class StateViewModel
{
    public const string STATE_INITIAL = 'initial';
    public const string STATE_LOADING = 'loading';
    public const string STATE_EMPTY = 'empty';
    public const string STATE_ERROR = 'error';
    public const string STATE_SUCCESS = 'success';

    public function __construct(
        public readonly string $state = self::STATE_INITIAL,
        public readonly string $titleKey = '',
        public readonly string $descriptionKey = '',
        public readonly string $actionLabelKey = '',
        public readonly string $actionUrl = '',
        public readonly string $icon = '',
        public readonly string $variant = 'neutral',
        public readonly array $translationParams = [],
        public readonly array $metadata = []
    ) {
    }

    public static function initial(string $titleKey = '', string $descriptionKey = '', string $icon = 'circle-info'): self
    {
        return new self(self::STATE_INITIAL, $titleKey, $descriptionKey, icon: $icon, variant: 'neutral');
    }

    public static function loading(string $titleKey = 'common.loading', string $descriptionKey = '', string $icon = 'spinner'): self
    {
        return new self(self::STATE_LOADING, $titleKey, $descriptionKey, icon: $icon, variant: 'neutral');
    }

    public static function empty(string $titleKey, string $descriptionKey = '', string $actionLabelKey = '', string $actionUrl = '', string $icon = 'inbox'): self
    {
        return new self(self::STATE_EMPTY, $titleKey, $descriptionKey, $actionLabelKey, $actionUrl, $icon, 'neutral');
    }

    public static function error(string $titleKey, string $descriptionKey = '', string $actionLabelKey = '', string $actionUrl = '', string $icon = 'triangle-exclamation'): self
    {
        return new self(self::STATE_ERROR, $titleKey, $descriptionKey, $actionLabelKey, $actionUrl, $icon, 'danger');
    }

    public static function success(string $titleKey, string $descriptionKey = '', string $actionLabelKey = '', string $actionUrl = '', string $icon = 'check-circle'): self
    {
        return new self(self::STATE_SUCCESS, $titleKey, $descriptionKey, $actionLabelKey, $actionUrl, $icon, 'success');
    }

    public function isLoading(): bool
    {
        return $this->state === self::STATE_LOADING;
    }

    public function isEmpty(): bool
    {
        return $this->state === self::STATE_EMPTY;
    }

    public function isError(): bool
    {
        return $this->state === self::STATE_ERROR;
    }

    public function isSuccess(): bool
    {
        return $this->state === self::STATE_SUCCESS;
    }

    public function hasAction(): bool
    {
        return $this->actionUrl !== '' && $this->actionLabelKey !== '';
    }

    public function toArray(): array
    {
        return [
            'state' => $this->state,
            'titleKey' => $this->titleKey,
            'descriptionKey' => $this->descriptionKey,
            'actionLabelKey' => $this->actionLabelKey,
            'actionUrl' => $this->actionUrl,
            'icon' => $this->icon,
            'variant' => $this->variant,
            'translationParams' => $this->translationParams,
            'metadata' => $this->metadata,
        ];
    }
}
