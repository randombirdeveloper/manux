<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use JsonSerializable;

final class RoleBadgeDesign implements JsonSerializable
{
    public function __construct(
        public string $text = '',
        public string $bgColor = '#6366f1',
        public string $textColor = '#ffffff',
        public string $borderColor = '#818cf8',
        public int $borderWidth = 1,
        public int $borderRadius = 9999,
        public string $icon = '',
        public int $iconPosX = 0,
        public int $iconPosY = 0,
        public string $watermarkText = '',
        public float $watermarkOpacity = 0.2,
        public string $effect = 'none',
        public string $css = 'bg-brand-600 text-white border-brand-600'
    ) {}

    public function toCssInlineStyle(): string
    {
        $styles = [];

        if ($this->bgColor !== '') {
            $styles[] = str_contains($this->bgColor, 'gradient')
                ? "background: {$this->bgColor}"
                : "background-color: {$this->bgColor}";
        }

        if ($this->textColor !== '') {
            $styles[] = "color: {$this->textColor}";
        }

        if ($this->borderWidth > 0 && $this->borderColor !== '') {
            $styles[] = "border: {$this->borderWidth}px solid {$this->borderColor}";
        } else {
            $styles[] = "border: none";
        }

        if ($this->borderRadius >= 0) {
            $styles[] = "border-radius: {$this->borderRadius}px";
        }

        $styles[] = "position: relative";
        $styles[] = "overflow: hidden";

        if ($this->effect === 'glow') {
            $styles[] = "box-shadow: 0 0 12px {$this->borderColor}";
        } elseif ($this->effect === 'neon') {
            $styles[] = "box-shadow: 0 0 8px {$this->bgColor}, 0 0 16px {$this->borderColor}";
        }

        return implode('; ', $styles) . ';';
    }

    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'bg_color' => $this->bgColor,
            'text_color' => $this->textColor,
            'border_color' => $this->borderColor,
            'border_width' => $this->borderWidth,
            'border_radius' => $this->borderRadius,
            'icon' => $this->icon,
            'icon_pos_x' => $this->iconPosX,
            'icon_pos_y' => $this->iconPosY,
            'watermark_text' => $this->watermarkText,
            'watermark_opacity' => $this->watermarkOpacity,
            'effect' => $this->effect,
            'css' => $this->css,
            'inline_style' => $this->toCssInlineStyle(),
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function toJson(): string
    {
        return (string)json_encode($this->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    public static function fromJson(string|array $data): self
    {
        if (is_string($data)) {
            $decoded = json_decode($data, true);
            $data = is_array($decoded) ? $decoded : [];
        }

        return new self(
            text: (string)($data['text'] ?? ''),
            bgColor: (string)($data['bg_color'] ?? '#6366f1'),
            textColor: (string)($data['text_color'] ?? '#ffffff'),
            borderColor: (string)($data['border_color'] ?? '#818cf8'),
            borderWidth: (int)($data['border_width'] ?? 1),
            borderRadius: (int)($data['border_radius'] ?? 9999),
            icon: (string)($data['icon'] ?? ''),
            iconPosX: (int)($data['icon_pos_x'] ?? 0),
            iconPosY: (int)($data['icon_pos_y'] ?? 0),
            watermarkText: (string)($data['watermark_text'] ?? ''),
            watermarkOpacity: (float)($data['watermark_opacity'] ?? 0.2),
            effect: (string)($data['effect'] ?? 'none'),
            css: (string)($data['css'] ?? 'bg-brand-600 text-white border-brand-600')
        );
    }
}
