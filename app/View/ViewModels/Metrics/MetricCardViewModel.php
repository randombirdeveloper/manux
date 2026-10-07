<?php

declare(strict_types=1);

namespace App\View\ViewModels\Metrics;

use App\View\Components\SafeAttributeBag;
use App\View\Components\TranslatableText;

final class MetricCardViewModel
{
    private const ALLOWED_TONES = ['neutral', 'primary', 'success', 'warning', 'danger', 'info'];

    private string $id;
    private string $icon;
    private TranslatableText $label;
    private string|int|float $value;
    private string $valueFormat;
    private string $tone;
    private ?string $title;
    private ?string $href;
    private SafeAttributeBag $attributes;
    private ?string $ariaLabel;

    public function __construct(
        string $icon,
        string|int|float $value,
        string|TranslatableText $label = '',
        string $labelKey = '',
        ?string $id = null,
        string $valueFormat = 'number',
        string $tone = 'neutral',
        ?string $title = null,
        ?string $href = null,
        array|SafeAttributeBag $attributes = [],
        ?string $ariaLabel = null
    ) {
        if ($label instanceof TranslatableText) {
            $this->label = $label;
        } elseif ($labelKey !== '') {
            $this->label = new TranslatableText($labelKey);
        } else {
            $this->label = new TranslatableText((string)$label);
        }

        $this->id = $id ?? ('metric_' . substr(md5($icon . ':' . $this->label->getKey() . ':' . (string)$value), 0, 10));
        $this->icon = preg_replace('/[^a-zA-Z0-9_-]/', '', $icon) ?: 'chart-pie';
        $this->value = $value;
        $this->valueFormat = $valueFormat;
        $this->tone = in_array($tone, self::ALLOWED_TONES, true) ? $tone : 'neutral';
        $this->title = $title;
        $this->href = $href;
        $this->attributes = $attributes instanceof SafeAttributeBag ? $attributes : SafeAttributeBag::fromArray($attributes);
        $this->ariaLabel = $ariaLabel;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function getLabel(): string
    {
        return $this->label->resolve();
    }

    public function getTranslatableLabel(): TranslatableText
    {
        return $this->label;
    }

    public function getLabelKey(): string
    {
        return $this->label->getKey();
    }

    public function getValue(): string|int|float
    {
        return $this->value;
    }

    public function getValueFormat(): string
    {
        return $this->valueFormat;
    }

    public function getTone(): string
    {
        return $this->tone;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getHref(): ?string
    {
        return $this->href;
    }

    public function getAttributes(): array
    {
        return $this->attributes->toArray();
    }

    public function getAttributeBag(): SafeAttributeBag
    {
        return $this->attributes;
    }

    public function getAriaLabel(): ?string
    {
        return $this->ariaLabel ?? $this->getLabel();
    }

    public function getFormattedValue(): string
    {
        if ($this->valueFormat === 'text') {
            return (string)$this->value;
        }

        if ($this->valueFormat === 'bytes') {
            $bytes = (float)$this->value;
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $i = 0;
            while ($bytes >= 1024 && $i < count($units) - 1) {
                $bytes /= 1024;
                $i++;
            }
            return number_format($bytes, $i > 0 ? 1 : 0) . ' ' . $units[$i];
        }

        if ($this->valueFormat === 'percentage' || $this->valueFormat === 'percent') {
            return number_format((float)$this->value, 1) . '%';
        }

        if ($this->valueFormat === 'compact' && is_numeric($this->value)) {
            $num = (float)$this->value;
            if ($num >= 1000000) {
                return number_format($num / 1000000, 1) . 'M';
            }
            if ($num >= 1000) {
                return number_format($num / 1000, 1) . 'K';
            }
            return (string)(int)$num;
        }

        if (is_numeric($this->value)) {
            return number_format((float)$this->value);
        }

        return (string)$this->value;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'icon' => $this->icon,
            'label' => $this->getLabel(),
            'labelKey' => $this->getLabelKey(),
            'value' => $this->value,
            'formattedValue' => $this->getFormattedValue(),
            'valueFormat' => $this->valueFormat,
            'tone' => $this->tone,
            'title' => $this->title,
            'href' => $this->href,
            'ariaLabel' => $this->getAriaLabel(),
            'attributes' => $this->attributes->toArray(),
        ];
    }
}
